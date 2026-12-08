<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

/** Angka & grafik dashboard admin/organizer. */
class StatsService
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    private function scoped($builder, array $user)
    {
        return service('access')->scopeByEvent($builder, $user, 'e.organizer_id');
    }

    public function summary(array $user): array
    {
        $events = $this->scoped($this->db->table('events e')->select("COUNT(*) AS total, SUM(status = 'published') AS published, SUM(status = 'pending_review') AS review", false)->where('e.deleted_at', null), $user)->get()->getRowArray();
        $stock  = $this->scoped($this->db->table('ticket_categories t')->select('COALESCE(SUM(t.quota),0) AS quota, COALESCE(SUM(t.sold_qty),0) AS sold, COALESCE(SUM(t.reserved_qty),0) AS reserved', false)
            ->join('events e', 'e.id = t.event_id')->where('t.deleted_at', null)->where('e.deleted_at', null), $user)->get()->getRowArray();
        $book = $this->scoped($this->db->table('bookings b')->select("COUNT(*) AS total, COALESCE(SUM(b.status = 'Paid'),0) AS paid, COALESCE(SUM(b.status = 'Pending'),0) AS pending, COALESCE(SUM(IF(b.status = 'Paid', b.subtotal, 0)),0) AS revenue", false)
            ->join('events e', 'e.id = b.event_id'), $user)->get()->getRowArray();
        $att = $this->scoped($this->db->table('e_tickets t')->select("COALESCE(SUM(t.status = 'Used'),0) AS used, COALESCE(SUM(t.status IN ('Valid','Used')),0) AS issued", false)
            ->join('booking_items bi', 'bi.id = t.booking_item_id')->join('bookings b', 'b.id = bi.booking_id')->join('events e', 'e.id = b.event_id'), $user)->get()->getRowArray();
        $verify = $this->scoped($this->db->table('payments p')->join('bookings b', 'b.id = p.booking_id')->join('events e', 'e.id = b.event_id')
            ->where('p.payment_status', 'Pending')->where('p.proof_file IS NOT NULL'), $user)->countAllResults();

        return [
            'events'    => (int) $events['total'], 'published' => (int) $events['published'], 'review' => (int) $events['review'],
            'quota'     => (int) $stock['quota'], 'sold' => (int) $stock['sold'], 'available' => (int) $stock['quota'] - (int) $stock['sold'] - (int) $stock['reserved'],
            'bookings'  => (int) $book['total'], 'paid' => (int) $book['paid'], 'pending' => (int) $book['pending'], 'revenue' => (float) $book['revenue'],
            'used'      => (int) $att['used'], 'issued' => (int) $att['issued'], 'verify' => $verify,
        ];
    }

    /** Pendapatan & tiket per hari, n hari terakhir. */
    public function daily(array $user, int $days = 14): array
    {
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $rows = $this->scoped($this->db->table('bookings b')->select('DATE(b.booking_date) AS d, SUM(b.subtotal) AS revenue, SUM(q.qty) AS tickets', false)
            ->join('events e', 'e.id = b.event_id')
            ->join('(SELECT booking_id, SUM(quantity) AS qty FROM booking_items GROUP BY booking_id) q', 'q.booking_id = b.id', '', false)
            ->where('b.status', 'Paid')->where('b.booking_date >=', $from), $user)
            ->groupBy('DATE(b.booking_date)', false)->get()->getResultArray();
        $by  = array_column($rows, null, 'd');
        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $d     = date('Y-m-d', strtotime($from . " +$i days"));
            $out[] = ['label' => tgl($d, 'day'), 'revenue' => (float) ($by[$d]['revenue'] ?? 0), 'tickets' => (int) ($by[$d]['tickets'] ?? 0)];
        }

        return $out;
    }

    public function popular(array $user, int $limit = 5): array
    {
        return $this->scoped($this->db->table('events e')
            ->select('e.id, e.event_name, e.poster, e.event_date, SUM(t.sold_qty) AS sold, SUM(t.quota) AS quota', false)
            ->join('ticket_categories t', 't.event_id = e.id AND t.deleted_at IS NULL')->where('e.deleted_at', null), $user)
            ->groupBy('e.id')->having('sold > 0')->orderBy('sold', 'DESC')->limit($limit)->get()->getResultArray();
    }

    public function recentBookings(array $user, int $limit = 6): array
    {
        return $this->scoped($this->db->table('bookings b')->select('b.*, e.event_name')->join('events e', 'e.id = b.event_id'), $user)
            ->orderBy('b.id', 'DESC')->limit($limit)->get()->getResultArray();
    }

    /** Rekap check-in per event yang sudah punya tiket. */
    public function attendance(array $user, int $limit = 6): array
    {
        return $this->scoped($this->db->table('e_tickets t')
            ->select("e.id, e.event_name, e.event_date, SUM(t.status = 'Used') AS used, COUNT(*) AS total", false)
            ->join('booking_items bi', 'bi.id = t.booking_item_id')->join('bookings b', 'b.id = bi.booking_id')->join('events e', 'e.id = b.event_id')
            ->whereIn('t.status', ['Valid', 'Used']), $user)
            ->groupBy('e.id')->orderBy('used', 'DESC')->limit($limit)->get()->getResultArray();
    }
}
