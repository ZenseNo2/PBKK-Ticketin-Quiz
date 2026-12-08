<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

/**
 * Pemesanan & stok.
 * Available = Quota - Reserved - Sold. Semua perubahan stok dilakukan di dalam
 * transaksi dengan baris kategori tiket terkunci (SELECT ... FOR UPDATE).
 */
class BookingService
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    public static function available(array $ticket): int
    {
        return max(0, (int) $ticket['quota'] - (int) $ticket['reserved_qty'] - (int) $ticket['sold_qty']);
    }

    /** Status penjualan satu kategori: on_sale | upcoming | ended | sold_out | inactive */
    public static function saleState(array $ticket, ?int $now = null): string
    {
        $now ??= time();

        return match (true) {
            $ticket['status'] !== 'active'         => 'inactive',
            $now < strtotime($ticket['sale_start']) => 'upcoming',
            $now > strtotime($ticket['sale_end'])   => 'ended',
            self::available($ticket) < 1            => 'sold_out',
            default                                 => 'on_sale',
        };
    }

    /** Total = (Harga x Quantity) + Admin Fee - Discount. Tiket gratis tidak dikenai biaya admin. */
    public static function total(float $subtotal, float $adminFee, float $discount = 0): array
    {
        $fee = $subtotal > 0 ? $adminFee : 0.0;

        return [
            'subtotal'     => $subtotal,
            'admin_fee'    => $fee,
            'discount'     => $discount,
            'total_amount' => max(0, $subtotal + $fee - $discount),
        ];
    }

    /**
     * @param array<int,int>   $quantities [ticket_category_id => qty]
     * @param array<int,array> $attendees  [ticket_category_id => [['name' =>, 'email' =>], ...]]
     */
    public function create(array $user, array $event, array $quantities, array $attendees, array $buyer): array
    {
        $quantities = array_filter(array_map('intval', $quantities), static fn ($q) => $q > 0);
        if ($quantities === []) {
            throw new DomainException('Pilih minimal satu tiket.');
        }
        if ($event['status'] !== 'published' || strtotime($event['event_date'] . ' ' . $event['end_time']) < time()) {
            throw new DomainException('Acara ini tidak lagi menerima pemesanan.');
        }
        $this->expireOverdue();
        ksort($quantities); // urutan penguncian konsisten -> mencegah deadlock

        return $this->atomic(function () use ($user, $event, $quantities, $attendees, $buyer) {
            $subtotal = 0.0;
            $items    = [];

            foreach ($quantities as $ticketId => $qty) {
                $ticket = $this->lockTicket($ticketId);
                if (! $ticket || (int) $ticket['event_id'] !== (int) $event['id'] || $ticket['deleted_at'] !== null) {
                    throw new DomainException('Kategori tiket tidak ditemukan.');
                }
                $state = self::saleState($ticket);
                if ($state !== 'on_sale') {
                    throw new DomainException($ticket['ticket_name'] . ': ' . [
                        'inactive' => 'tidak dijual', 'upcoming' => 'penjualan belum dibuka', 'ended' => 'penjualan sudah ditutup', 'sold_out' => 'tiket habis',
                    ][$state] . '.');
                }
                if ($qty > (int) $ticket['max_per_order']) {
                    throw new DomainException($ticket['ticket_name'] . ': maksimal ' . $ticket['max_per_order'] . ' tiket per pesanan.');
                }
                if ($qty > self::available($ticket)) {
                    throw new DomainException($ticket['ticket_name'] . ': sisa tiket hanya ' . self::available($ticket) . '.');
                }
                $names = array_values($attendees[$ticketId] ?? []);
                if (count($names) !== $qty) {
                    throw new DomainException('Data peserta belum lengkap.');
                }

                $this->db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty + ? WHERE id = ?', [$qty, $ticketId]);
                $line      = (float) $ticket['price'] * $qty;
                $subtotal += $line;
                $items[]   = [
                    'ticket_category_id' => $ticketId,
                    'quantity'           => $qty,
                    'unit_price'         => $ticket['price'], // snapshot harga
                    'subtotal'           => $line,
                    'attendees'          => json_encode($names, JSON_UNESCAPED_UNICODE),
                ];
            }

            $now     = date('Y-m-d H:i:s');
            $minutes = max(1, (int) setting('booking_expiry_minutes'));
            $booking = array_merge([
                'booking_code' => $this->generateCode(),
                'user_id'      => $user['id'],
                'event_id'     => $event['id'],
                'buyer_name'   => $buyer['name'],
                'buyer_email'  => $buyer['email'],
                'buyer_phone'  => $buyer['phone'],
                'booking_date' => $now,
                'status'       => 'Pending',
                'expired_at'   => date('Y-m-d H:i:s', time() + $minutes * 60),
                'created_at'   => $now,
                'updated_at'   => $now,
            ], self::total($subtotal, (float) setting('admin_fee')));

            $this->db->table('bookings')->insert($booking);
            $booking['id'] = $this->db->insertID();

            foreach ($items as $item) {
                $this->db->table('booking_items')->insert($item + ['booking_id' => $booking['id']]);
            }
            service('activity')->log('booking.create', 'Booking ' . $booking['booking_code'] . ' dibuat untuk ' . $event['event_name'], (int) $user['id']);

            return $booking;
        });
    }

    /** Kedaluwarsakan semua booking lewat batas waktu. Dipanggil cron (spark bookings:expire) dan secara lazy. */
    public function expireOverdue(): int
    {
        $rows = $this->db->table('bookings')->select('id')
            ->where('status', 'Pending')->where('expired_at <', date('Y-m-d H:i:s'))
            ->limit(200)->get()->getResultArray();
        $n = 0;

        foreach ($rows as $row) {
            $n += (int) $this->close((int) $row['id'], 'Expired');
        }

        return $n;
    }

    public function cancel(array $booking): void
    {
        if (! $this->close((int) $booking['id'], 'Cancelled')) {
            throw new DomainException('Booking ini tidak dapat dibatalkan.');
        }
    }

    /** Tutup booking Pending (Expired/Cancelled) dan kembalikan stok. Aman dipanggil berulang. */
    private function close(int $bookingId, string $status): bool
    {
        return $this->atomic(function () use ($bookingId, $status) {
            $booking = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$bookingId])->getRowArray();
            if (! $booking || $booking['status'] !== 'Pending') {
                return false;
            }
            if ($status === 'Expired' && strtotime($booking['expired_at']) >= time()) {
                return false;
            }
            $now = date('Y-m-d H:i:s');
            $this->db->table('bookings')->where('id', $bookingId)->update(['status' => $status, 'updated_at' => $now]);
            $this->db->table('payments')->where(['booking_id' => $bookingId, 'payment_status' => 'Pending'])
                ->update(['payment_status' => $status === 'Expired' ? 'Expired' : 'Failed', 'updated_at' => $now]);

            foreach ($this->items($bookingId) as $item) {
                $this->lockTicket((int) $item['ticket_category_id']);
                $this->db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty - ? WHERE id = ?', [$item['quantity'], $item['ticket_category_id']]);
            }
            service('activity')->log('booking.' . strtolower($status), 'Booking ' . $booking['booking_code'] . ' → ' . $status);

            return true;
        });
    }

    /** Item booking, terurut per kategori agar penguncian konsisten. */
    public function items(int $bookingId): array
    {
        return $this->db->table('booking_items bi')->select('bi.*, tc.ticket_name')
            ->join('ticket_categories tc', 'tc.id = bi.ticket_category_id')
            ->where('bi.booking_id', $bookingId)->orderBy('bi.ticket_category_id')->get()->getResultArray();
    }

    /** Booking + data event untuk tampilan. */
    public function findByCode(string $code): ?array
    {
        return $this->db->table('bookings b')
            ->select('b.*, e.event_name, e.slug, e.poster, e.event_date, e.start_time, e.end_time, e.venue, e.address, e.organizer_id, u.name AS customer_name, u.email AS customer_email')
            ->join('events e', 'e.id = b.event_id')->join('users u', 'u.id = b.user_id')
            ->where('b.booking_code', $code)->get()->getRowArray();
    }

    public function lockTicket(int $id): ?array
    {
        return $this->db->query('SELECT * FROM ticket_categories WHERE id = ? FOR UPDATE', [$id])->getRowArray();
    }

    private function generateCode(): string
    {
        do {
            $code = 'TKN-' . date('ymd') . '-' . self::randomCode(6);
        } while ($this->db->table('bookings')->where('booking_code', $code)->countAllResults() > 0);

        return $code;
    }

    /** Kode acak tanpa karakter yang mirip (0/O, 1/I). */
    public static function randomCode(int $len): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $out      = '';
        for ($i = 0; $i < $len; $i++) {
            $out .= $alphabet[random_int(0, 31)];
        }

        return $out;
    }

    /** Jalankan dalam transaksi; rollback bila ada exception apa pun. */
    public function atomic(callable $fn)
    {
        $this->db->transException(true)->transBegin();

        try {
            $result = $fn();
            if ($this->db->transStatus() === false) { // query gagal tanpa exception (DBDebug = false)
                throw new \RuntimeException('Transaksi database gagal.');
            }
            $this->db->transCommit();

            return $result;
        } catch (\Throwable $e) {
            $this->db->transRollback();

            throw $e;
        }
    }
}
