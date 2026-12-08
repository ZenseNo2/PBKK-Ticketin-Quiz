<?php

namespace App\Services;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use Dompdf\Dompdf;
use Dompdf\Options;

/** Penerbitan e-ticket, PDF, dan validasi check-in. */
class TicketService
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /** Terbitkan satu e-ticket per peserta. Dipanggil di dalam transaksi pembayaran. */
    public function issue(int $bookingId): int
    {
        $n = 0;

        foreach (service('booking')->items($bookingId) as $item) {
            if ($this->db->table('e_tickets')->where('booking_item_id', $item['id'])->countAllResults() > 0) {
                continue; // sudah terbit
            }

            foreach (json_decode($item['attendees'] ?? '[]', true) as $a) {
                $this->db->table('e_tickets')->insert([
                    'booking_item_id' => $item['id'],
                    'ticket_code'     => 'ETK-' . BookingService::randomCode(4) . '-' . BookingService::randomCode(6),
                    'attendee_name'   => $a['name'],
                    'attendee_email'  => $a['email'] ?? null,
                    'qr_token'        => bin2hex(random_bytes(32)),
                    'status'          => 'Valid',
                    'issued_at'       => date('Y-m-d H:i:s'),
                ]);
                $n++;
            }
        }

        return $n;
    }

    public function query(): BaseBuilder
    {
        return $this->db->table('e_tickets t')
            ->select('t.*, tc.ticket_name, bi.unit_price, b.id AS booking_id, b.booking_code, b.status AS booking_status, b.user_id, b.event_id, b.buyer_name, e.event_name, e.slug, e.poster, e.event_date, e.start_time, e.end_time, e.venue, e.address, e.organizer_id, c.category_name, c.color AS category_color, ci.checkin_time')
            ->join('booking_items bi', 'bi.id = t.booking_item_id')
            ->join('ticket_categories tc', 'tc.id = bi.ticket_category_id')
            ->join('bookings b', 'b.id = bi.booking_id')
            ->join('events e', 'e.id = b.event_id')
            ->join('event_categories c', 'c.id = e.category_id')
            ->join('check_ins ci', "ci.e_ticket_id = t.id AND ci.status = 'Accepted'", 'left');
    }

    public function pdf(array $tickets): string
    {
        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setDefaultFont('Helvetica');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('pdf/eticket', ['tickets' => $tickets, 'qr' => service('qrcode')]));
        $dompdf->setPaper('A5', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Validasi & check-in. Perubahan Valid -> Used memakai UPDATE bersyarat,
     * sehingga dari dua petugas yang memindai bersamaan hanya satu yang berhasil.
     *
     * @return array{ok:bool, reason:string, message:string, ticket:?array}
     */
    public function checkIn(string $code, int $eventId, array $officer): array
    {
        $code   = trim($code);
        $column = preg_match('/^[0-9a-f]{64}$/', $code) ? 't.qr_token' : 't.ticket_code';
        $ticket = $code === '' ? null : $this->query()->where($column, $column === 't.ticket_code' ? strtoupper($code) : $code)->get()->getRowArray();

        if (! $ticket) {
            service('activity')->log('checkin.unknown', 'Kode tidak dikenal pada event #' . $eventId, (int) $officer['id']);

            return $this->reject(null, 'unknown', 'Tiket tidak dikenal. QR ini bukan tiket TIKETIN.');
        }
        if ((int) $ticket['event_id'] !== $eventId) {
            service('activity')->log('checkin.wrong_event', $ticket['ticket_code'] . ' dipindai pada event #' . $eventId, (int) $officer['id']);

            // Data peserta event lain tidak ditampilkan.
            return $this->reject(null, 'wrong_event', 'Tiket ini untuk acara lain.');
        }
        if ($ticket['booking_status'] !== 'Paid') {
            return $this->reject($ticket, 'unpaid', 'Pembayaran tiket ini tidak lunas (' . status_label($ticket['booking_status'])[0] . ').', $officer);
        }
        if ($ticket['status'] === 'Cancelled') {
            return $this->reject($ticket, 'cancelled', 'Tiket ini sudah dibatalkan.', $officer);
        }

        $accepted = service('booking')->atomic(function () use ($ticket, $officer, $eventId) {
            $this->db->query("UPDATE e_tickets SET status = 'Used' WHERE id = ? AND status = 'Valid'", [$ticket['id']]);
            if ($this->db->affectedRows() !== 1) {
                return false;
            }
            $this->db->table('check_ins')->insert([
                'e_ticket_id' => $ticket['id'], 'event_id' => $eventId, 'officer_id' => $officer['id'],
                'checkin_time' => date('Y-m-d H:i:s'), 'status' => 'Accepted', 'note' => 'Check-in berhasil',
            ]);
            service('activity')->log('checkin.accepted', $ticket['ticket_code'] . ' – ' . $ticket['event_name'], (int) $officer['id']);

            return true;
        });

        $fresh = $this->query()->where('t.id', $ticket['id'])->get()->getRowArray();
        if (! $accepted) {
            if ($fresh['status'] === 'Cancelled') {
                return $this->reject($fresh, 'cancelled', 'Tiket ini sudah dibatalkan.', $officer);
            }

            return $this->reject($fresh, 'used', 'Tiket sudah dipakai pada ' . tgl($fresh['checkin_time'], 'short', true) . '.', $officer);
        }

        return ['ok' => true, 'reason' => 'accepted', 'message' => 'Check-in berhasil. Selamat datang!', 'ticket' => $fresh];
    }

    private function reject(?array $ticket, string $reason, string $message, ?array $officer = null): array
    {
        if ($ticket && $officer) {
            $this->db->table('check_ins')->insert([
                'e_ticket_id' => $ticket['id'], 'event_id' => $ticket['event_id'], 'officer_id' => $officer['id'],
                'checkin_time' => date('Y-m-d H:i:s'), 'status' => 'Rejected', 'note' => mb_substr($message, 0, 160),
            ]);
        }

        return ['ok' => false, 'reason' => $reason, 'message' => $message, 'ticket' => $ticket];
    }

    /** Ringkasan kehadiran satu event. */
    public function attendance(int $eventId): array
    {
        $rows = $this->db->table('e_tickets t')->select('t.status, COUNT(*) AS n')
            ->join('booking_items bi', 'bi.id = t.booking_item_id')->join('bookings b', 'b.id = bi.booking_id')
            ->where('b.event_id', $eventId)->whereIn('t.status', ['Valid', 'Used'])
            ->groupBy('t.status')->get()->getResultArray();
        $by = array_column($rows, 'n', 'status');

        return ['used' => (int) ($by['Used'] ?? 0), 'total' => (int) array_sum($by)];
    }
}
