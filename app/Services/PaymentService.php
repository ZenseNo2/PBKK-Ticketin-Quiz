<?php

namespace App\Services;

use App\Services\Gateway\PaymentGatewayInterface;
use App\Services\Gateway\SandboxGateway;
use CodeIgniter\Database\BaseConnection;

/** Pembayaran: tagihan, callback, verifikasi manual, refund. */
class PaymentService
{
    private BaseConnection $db;
    private BookingService $bookings;

    public function __construct()
    {
        $this->db       = db_connect();
        $this->bookings = service('booking');
    }

    public function gateway(): PaymentGatewayInterface
    {
        $cfg = config('Payment');
        if ($cfg->driver === 'sandbox') {
            if (ENVIRONMENT === 'production') {
                throw new \RuntimeException('Gateway sandbox tidak boleh dipakai di production.');
            }

            return new SandboxGateway($cfg->webhookSecret);
        }

        throw new \RuntimeException('Driver pembayaran tidak dikenal: ' . $cfg->driver);
    }

    /** Buat percobaan pembayaran untuk booking Pending. Booking gratis langsung lunas. */
    public function create(array $booking, string $method): array
    {
        $free = (float) $booking['total_amount'] <= 0;
        if (! $free && ! isset(config('Payment')->methods[$method])) {
            throw new DomainException('Metode pembayaran tidak dikenal.');
        }

        $payment = $this->bookings->atomic(function () use ($booking, $method, $free) {
            $row = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$booking['id']])->getRowArray();
            if ($row['status'] !== 'Pending') {
                throw new DomainException('Booking ini tidak lagi menunggu pembayaran.');
            }
            if (strtotime($row['expired_at']) < time()) {
                throw new DomainException('Batas waktu pembayaran sudah lewat.');
            }
            $proof = $this->db->table('payments')->where(['booking_id' => $row['id'], 'payment_status' => 'Pending'])->where('proof_file IS NOT NULL')->countAllResults();
            if ($proof > 0) {
                throw new DomainException('Bukti transfer Anda sedang diverifikasi.');
            }
            $now = date('Y-m-d H:i:s');
            // Percobaan sebelumnya digantikan oleh yang baru.
            $this->db->table('payments')->where(['booking_id' => $row['id'], 'payment_status' => 'Pending'])
                ->update(['payment_status' => 'Failed', 'note' => 'Diganti metode lain', 'updated_at' => $now]);

            $payment = [
                'booking_id'        => $row['id'],
                'payment_reference' => 'PAY-' . date('ymd') . '-' . BookingService::randomCode(10),
                'payment_method'    => $free ? 'free' : $method,
                'amount'            => $row['total_amount'],
                'payment_status'    => 'Pending',
                'created_at'        => $now,
                'updated_at'        => $now,
            ];
            $payment['pay_code'] = $free ? null : $this->gateway()->createCharge($payment, $row);
            $this->db->table('payments')->insert($payment);
            $payment['id'] = $this->db->insertID();
            service('activity')->log('payment.create', $payment['payment_reference'] . ' (' . $payment['payment_method'] . ') untuk ' . $row['booking_code'], (int) $row['user_id']);

            return $payment;
        });

        if ($free) {
            $this->settle((int) $payment['id'], null, 'Tiket gratis');
        }

        return $payment;
    }

    /**
     * Proses callback gateway: signature -> idempotency -> cocokkan referensi & nominal -> transisi status.
     *
     * @return array{code:int, result:string}
     */
    public function handleWebhook(string $raw, string $signature): array
    {
        $gateway = $this->gateway();
        $valid   = $gateway->verifySignature($raw, $signature);
        $data    = json_decode($raw, true);

        if (! $valid || ! is_array($data)) {
            $this->logCallback(null, null, $raw, $valid, 'ditolak: signature/payload tidak valid');

            return ['code' => 401, 'result' => 'invalid_signature'];
        }

        $evt     = $gateway->parse($data);
        $payment = $evt['reference'] !== '' ? $this->db->table('payments')->where('payment_reference', $evt['reference'])->get()->getRowArray() : null;
        if (! $payment || $evt['event_id'] === '' || $evt['status'] === '') {
            $this->logCallback($payment['id'] ?? null, null, $raw, true, 'ditolak: referensi/status tidak dikenal');

            return ['code' => 422, 'result' => 'unknown_reference'];
        }
        // Klaim event_id; unique index menjamin satu event hanya diproses sekali.
        if (! $this->logCallback((int) $payment['id'], $evt['event_id'], $raw, true, 'diproses')) {
            $this->logCallback((int) $payment['id'], null, $raw, true, 'diabaikan: callback berulang');

            return ['code' => 200, 'result' => 'duplicate'];
        }
        if (abs($evt['amount'] - (float) $payment['amount']) > 0.001) {
            $this->setLogResult($evt['event_id'], 'ditolak: nominal tidak cocok');

            return ['code' => 422, 'result' => 'amount_mismatch'];
        }

        try {
            $result = $evt['status'] === 'Paid'
                ? $this->settle((int) $payment['id'], null, 'Callback gateway')
                : $this->fail((int) $payment['id'], $evt['status'], 'Callback gateway');
        } catch (\Throwable $e) {
            // Lepas klaim agar gateway dapat mengirim ulang.
            $this->db->table('payment_logs')->where('gateway_event_id', $evt['event_id'])
                ->update(['gateway_event_id' => null, 'result' => 'galat: akan dicoba ulang']);

            throw $e;
        }
        $this->setLogResult($evt['event_id'], $result);

        return ['code' => 200, 'result' => $result];
    }

    /**
     * Selesaikan pembayaran: booking Paid, stok reserved -> sold, e-ticket terbit. Idempotent & atomik.
     */
    public function settle(int $paymentId, ?int $verifierId, string $note): string
    {
        $bookingId = (int) ($this->db->table('payments')->select('booking_id')->where('id', $paymentId)->get()->getRow('booking_id') ?? 0);

        $result = $this->bookings->atomic(function () use ($paymentId, $bookingId, $verifierId, $note) {
            $booking = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$bookingId])->getRowArray();
            $payment = $this->db->query('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$paymentId])->getRowArray();
            $now     = date('Y-m-d H:i:s');

            if ($payment['payment_status'] === 'Paid') {
                return 'already_paid';
            }
            if ($booking['status'] !== 'Pending') {
                // Dana masuk setelah booking ditutup: jangan terbitkan tiket, tandai untuk refund manual.
                $this->db->table('payments')->where('id', $paymentId)
                    ->update(['note' => 'Dana masuk saat booking ' . $booking['status'] . ' – perlu refund', 'updated_at' => $now]);

                return 'booking_closed';
            }

            $this->db->table('payments')->where('id', $paymentId)->update([
                'payment_status' => 'Paid', 'paid_at' => $now, 'verified_by' => $verifierId, 'note' => $note, 'updated_at' => $now,
            ]);
            $this->db->table('payments')->where(['booking_id' => $bookingId, 'payment_status' => 'Pending'])
                ->update(['payment_status' => 'Failed', 'note' => 'Booking dilunasi lewat pembayaran lain', 'updated_at' => $now]);
            $this->db->table('bookings')->where('id', $bookingId)->update(['status' => 'Paid', 'updated_at' => $now]);

            foreach ($this->bookings->items($bookingId) as $item) {
                $this->bookings->lockTicket((int) $item['ticket_category_id']);
                $this->db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty - ?, sold_qty = sold_qty + ? WHERE id = ?', [$item['quantity'], $item['quantity'], $item['ticket_category_id']]);
            }
            service('tickets')->issue($bookingId);
            service('activity')->log('payment.paid', $payment['payment_reference'] . ' lunas untuk ' . $booking['booking_code'], $verifierId ?? (int) $booking['user_id']);

            return 'paid';
        });

        if ($result === 'paid') {
            service('mailer')->sendTickets($bookingId); // setelah commit; kegagalan email tidak membatalkan pembayaran
        }

        return $result;
    }

    public function fail(int $paymentId, string $status, string $note, ?int $verifierId = null): string
    {
        return $this->bookings->atomic(function () use ($paymentId, $status, $note, $verifierId) {
            $payment = $this->db->query('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$paymentId])->getRowArray();
            if ($payment['payment_status'] !== 'Pending') {
                return 'ignored';
            }
            $this->db->table('payments')->where('id', $paymentId)->update([
                'payment_status' => $status, 'note' => $note, 'verified_by' => $verifierId, 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            service('activity')->log('payment.' . strtolower($status), $payment['payment_reference'] . ': ' . $note, $verifierId);

            return strtolower($status);
        });
    }

    /** Simpan bukti transfer dan beri waktu verifikasi 24 jam (stok tetap direservasi). */
    public function attachProof(array $payment, string $file): void
    {
        $this->bookings->atomic(function () use ($payment, $file) {
            $booking = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$payment['booking_id']])->getRowArray();
            $row     = $this->db->query('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$payment['id']])->getRowArray();
            if ($booking['status'] !== 'Pending' || $row['payment_status'] !== 'Pending' || $row['payment_method'] !== 'manual_transfer' || strtotime($booking['expired_at']) < time()) {
                throw new DomainException('Pembayaran ini tidak lagi menerima bukti transfer.');
            }
            $now = date('Y-m-d H:i:s');
            $this->db->table('payments')->where('id', $row['id'])->update(['proof_file' => $file, 'note' => 'Menunggu verifikasi', 'updated_at' => $now]);
            $this->db->table('bookings')->where('id', $booking['id'])->update(['expired_at' => date('Y-m-d H:i:s', time() + 86400), 'updated_at' => $now]);
            service('activity')->log('payment.proof', 'Bukti transfer diunggah untuk ' . $row['payment_reference']);
        });
    }

    /** Refund booking lunas: tiket dibatalkan & stok kembali. Ditolak bila ada tiket yang sudah dipakai. */
    public function refund(array $booking, int $actorId): void
    {
        $this->bookings->atomic(function () use ($booking, $actorId) {
            $row = $this->db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$booking['id']])->getRowArray();
            if ($row['status'] !== 'Paid') {
                throw new DomainException('Hanya booking lunas yang dapat direfund.');
            }
            $items   = $this->bookings->items((int) $row['id']);
            $itemIds = array_column($items, 'id');
            $tickets = $this->db->query('SELECT * FROM e_tickets WHERE booking_item_id IN ? FOR UPDATE', [$itemIds])->getResultArray();
            if (in_array('Used', array_column($tickets, 'status'), true)) {
                throw new DomainException('Ada tiket yang sudah dipakai, refund tidak dapat dilakukan.');
            }
            $now = date('Y-m-d H:i:s');
            $this->db->table('bookings')->where('id', $row['id'])->update(['status' => 'Refunded', 'updated_at' => $now]);
            $this->db->table('payments')->where(['booking_id' => $row['id'], 'payment_status' => 'Paid'])
                ->update(['payment_status' => 'Refunded', 'note' => 'Refund disetujui', 'verified_by' => $actorId, 'updated_at' => $now]);
            $this->db->table('e_tickets')->whereIn('booking_item_id', $itemIds)->update(['status' => 'Cancelled']);

            foreach ($items as $item) {
                $this->bookings->lockTicket((int) $item['ticket_category_id']);
                $this->db->query('UPDATE ticket_categories SET sold_qty = sold_qty - ? WHERE id = ?', [$item['quantity'], $item['ticket_category_id']]);
            }
            service('activity')->log('payment.refund', 'Refund ' . $row['booking_code'], $actorId);
        });
    }

    private function logCallback(?int $paymentId, ?string $eventId, string $raw, bool $valid, string $result): bool
    {
        $this->db->query(
            'INSERT IGNORE INTO payment_logs (payment_id, gateway_event_id, payload, signature_valid, result, processed_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$paymentId, $eventId, mb_substr(mb_scrub($raw), 0, 4000), (int) $valid, $result, date('Y-m-d H:i:s')]
        );

        return $this->db->affectedRows() === 1;
    }

    private function setLogResult(string $eventId, string $result): void
    {
        $this->db->table('payment_logs')->where('gateway_event_id', $eventId)->update(['result' => $result]);
    }
}
