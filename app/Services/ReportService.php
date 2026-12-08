<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Laporan FR-061 s.d. FR-067 (pratinjau, PDF, Excel). */
class ReportService
{
    public const TYPES = [
        'events'     => ['Daftar Acara', 'calendar-event', 'blue', 'Semua acara beserta kuota dan status'],
        'sales'      => ['Penjualan Tiket', 'ticket-perforated', 'orange', 'Rincian tiket per pesanan lunas'],
        'payments'   => ['Transaksi Pembayaran', 'credit-card', 'green', 'Semua percobaan pembayaran'],
        'revenue'    => ['Pendapatan per Acara', 'cash-stack', 'indigo', 'Total pendapatan tiap acara'],
        'categories' => ['Penjualan per Kategori Tiket', 'tags', 'purple', 'Terjual dan sisa per kategori'],
        'attendees'  => ['Daftar Peserta', 'people', 'teal', 'Pemilik tiket yang diterbitkan'],
        'attendance' => ['Kehadiran Peserta', 'person-check', 'red', 'Status check-in tiap peserta'],
    ];

    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * @param array{from?:?string,to?:?string,event_id?:?int} $f
     *
     * @return array{title:string, columns:array<string,string>, rows:array, totals:array}
     */
    public function build(string $type, array $f, array $user): array
    {
        if (! isset(self::TYPES[$type])) {
            throw new DomainException('Jenis laporan tidak dikenal.');
        }
        [$dateCol, $builder, $columns] = $this->{'q' . ucfirst($type)}($f);

        service('access')->scopeByEvent($builder, $user, 'e.organizer_id');
        if (! empty($f['event_id'])) {
            $builder->where('e.id', (int) $f['event_id']);
        }
        if ($dateCol !== null) {
            if (! empty($f['from'])) {
                $builder->where($dateCol . ' >=', $f['from'] . ' 00:00:00');
            }
            if (! empty($f['to'])) {
                $builder->where($dateCol . ' <=', $f['to'] . ' 23:59:59');
            }
        }
        $rows   = $builder->get()->getResultArray();
        $totals = [];

        foreach ($columns as $key => $label) {
            if (in_array($key, ['quota', 'sold', 'reserved', 'available', 'quantity', 'subtotal', 'gross', 'orders', 'tickets'], true)
                || ($key === 'amount' && $type === 'payments')) {
                $totals[$key] = $type === 'payments' && $key === 'amount'
                    ? array_sum(array_map(static fn ($r) => $r['status'] === 'Paid' ? (float) $r['amount'] : 0, $rows))
                    : array_sum(array_column($rows, $key));
            }
        }

        return ['title' => self::TYPES[$type][0], 'columns' => $columns, 'rows' => $rows, 'totals' => $rows === [] ? [] : $totals];
    }

    /** Filter periode untuk subquery pesanan lunas (dipakai laporan agregat). */
    private function paidJoin(array $f): string
    {
        $cond = "b.status = 'Paid'";
        if (! empty($f['from'])) {
            $cond .= ' AND b.booking_date >= ' . $this->db->escape($f['from'] . ' 00:00:00');
        }
        if (! empty($f['to'])) {
            $cond .= ' AND b.booking_date <= ' . $this->db->escape($f['to'] . ' 23:59:59');
        }

        return $cond;
    }

    private function qEvents(array $f): array
    {
        $b = $this->db->table('events e')
            ->select('e.event_name, c.category_name, u.name AS organizer, e.event_date, e.venue, COALESCE(SUM(t.quota),0) AS quota, COALESCE(SUM(t.sold_qty),0) AS sold, e.status')
            ->join('event_categories c', 'c.id = e.category_id')->join('users u', 'u.id = e.organizer_id')
            ->join('ticket_categories t', 't.event_id = e.id AND t.deleted_at IS NULL', 'left')
            ->where('e.deleted_at', null)->groupBy('e.id')->orderBy('e.event_date');

        return ['e.event_date', $b, ['event_name' => 'Acara', 'category_name' => 'Kategori', 'organizer' => 'Organizer', 'event_date' => 'Tanggal', 'venue' => 'Lokasi', 'quota' => 'Kuota', 'sold' => 'Terjual', 'status' => 'Status']];
    }

    private function qSales(array $f): array
    {
        $b = $this->db->table('booking_items bi')
            ->select('b.booking_code, b.booking_date, b.buyer_name, e.event_name, t.ticket_name, bi.quantity, bi.unit_price, bi.subtotal')
            ->join('bookings b', "b.id = bi.booking_id AND b.status = 'Paid'")->join('events e', 'e.id = b.event_id')
            ->join('ticket_categories t', 't.id = bi.ticket_category_id')->orderBy('b.booking_date', 'DESC');

        return ['b.booking_date', $b, ['booking_code' => 'Kode Booking', 'booking_date' => 'Tanggal', 'buyer_name' => 'Pemesan', 'event_name' => 'Acara', 'ticket_name' => 'Tiket', 'quantity' => 'Jumlah', 'unit_price' => 'Harga', 'subtotal' => 'Subtotal']];
    }

    private function qPayments(array $f): array
    {
        $b = $this->db->table('payments p')
            ->select('p.payment_reference, p.created_at, b.booking_code, e.event_name, p.payment_method, p.amount, p.payment_status AS status, p.paid_at')
            ->join('bookings b', 'b.id = p.booking_id')->join('events e', 'e.id = b.event_id')->orderBy('p.created_at', 'DESC');

        return ['p.created_at', $b, ['payment_reference' => 'Referensi', 'created_at' => 'Dibuat', 'booking_code' => 'Kode Booking', 'event_name' => 'Acara', 'payment_method' => 'Metode', 'amount' => 'Nominal', 'status' => 'Status', 'paid_at' => 'Dibayar']];
    }

    private function qRevenue(array $f): array
    {
        $b = $this->db->table('events e')
            ->select('e.event_name, e.event_date, COUNT(b.id) AS orders, COALESCE(SUM(bi.qty),0) AS tickets, COALESCE(SUM(bi.gross),0) AS gross')
            ->join('bookings b', 'b.event_id = e.id AND ' . $this->paidJoin($f), 'left', false)
            ->join('(SELECT booking_id, SUM(quantity) AS qty, SUM(subtotal) AS gross FROM booking_items GROUP BY booking_id) bi', 'bi.booking_id = b.id', 'left', false)
            ->where('e.deleted_at', null)->groupBy('e.id')->orderBy('gross', 'DESC');

        return [null, $b, ['event_name' => 'Acara', 'event_date' => 'Tanggal', 'orders' => 'Pesanan Lunas', 'tickets' => 'Tiket Terjual', 'gross' => 'Pendapatan Tiket']];
    }

    private function qCategories(array $f): array
    {
        $b = $this->db->table('ticket_categories t')
            ->select('e.event_name, t.ticket_name, t.price, t.quota, t.reserved_qty AS reserved, t.sold_qty AS sold, (t.quota - t.reserved_qty - t.sold_qty) AS available, COALESCE(s.gross,0) AS gross', false)
            ->join('events e', 'e.id = t.event_id')
            ->join('(SELECT bi.ticket_category_id, SUM(bi.subtotal) AS gross FROM booking_items bi JOIN bookings b ON b.id = bi.booking_id AND ' . $this->paidJoin($f) . ' GROUP BY bi.ticket_category_id) s', 's.ticket_category_id = t.id', 'left', false)
            ->where('t.deleted_at', null)->where('e.deleted_at', null)->orderBy('e.event_name')->orderBy('t.price');

        return [null, $b, ['event_name' => 'Acara', 'ticket_name' => 'Kategori Tiket', 'price' => 'Harga', 'quota' => 'Kuota', 'reserved' => 'Direservasi', 'sold' => 'Terjual', 'available' => 'Sisa', 'gross' => 'Pendapatan']];
    }

    private function qAttendees(array $f): array
    {
        $b = $this->ticketBase()->select('t.ticket_code, t.attendee_name, t.attendee_email, e.event_name, tc.ticket_name, b.booking_code, t.status')->orderBy('e.event_name')->orderBy('t.attendee_name');

        return ['t.issued_at', $b, ['ticket_code' => 'Kode Tiket', 'attendee_name' => 'Peserta', 'attendee_email' => 'Email', 'event_name' => 'Acara', 'ticket_name' => 'Tiket', 'booking_code' => 'Kode Booking', 'status' => 'Status']];
    }

    private function qAttendance(array $f): array
    {
        $b = $this->ticketBase()->select("t.attendee_name, t.ticket_code, e.event_name, tc.ticket_name, IF(t.status = 'Used', 'Hadir', 'Belum hadir') AS presence, ci.checkin_time, o.name AS officer", false)
            ->join('check_ins ci', "ci.e_ticket_id = t.id AND ci.status = 'Accepted'", 'left')->join('users o', 'o.id = ci.officer_id', 'left')
            ->whereIn('t.status', ['Valid', 'Used'])->orderBy('ci.checkin_time', 'DESC')->orderBy('t.attendee_name');

        return ['e.event_date', $b, ['attendee_name' => 'Peserta', 'ticket_code' => 'Kode Tiket', 'event_name' => 'Acara', 'ticket_name' => 'Tiket', 'presence' => 'Kehadiran', 'checkin_time' => 'Waktu Check-in', 'officer' => 'Petugas']];
    }

    private function ticketBase()
    {
        return $this->db->table('e_tickets t')
            ->join('booking_items bi', 'bi.id = t.booking_item_id')->join('ticket_categories tc', 'tc.id = bi.ticket_category_id')
            ->join('bookings b', 'b.id = bi.booking_id')->join('events e', 'e.id = b.event_id');
    }

    public static function isMoney(string $key): bool
    {
        return in_array($key, ['unit_price', 'subtotal', 'amount', 'gross', 'price'], true);
    }

    public static function isNumber(string $key): bool
    {
        return self::isMoney($key) || in_array($key, ['quota', 'sold', 'reserved', 'available', 'quantity', 'orders', 'tickets'], true);
    }

    /** Nilai siap tampil. */
    public static function format(string $key, $value): string
    {
        return match (true) {
            $value === null || $value === ''                                  => '—',
            self::isMoney($key)                                               => rupiah($value),
            self::isNumber($key)                                              => number_format((float) $value, 0, ',', '.'),
            $key === 'event_date'                                             => tgl($value, 'short'),
            in_array($key, ['booking_date', 'created_at', 'paid_at', 'checkin_time'], true) => tgl($value, 'short', true),
            $key === 'status'                                                 => status_label($value)[0],
            $key === 'payment_method'                                         => $value === 'free' ? 'Gratis' : pay_method($value)['label'],
            default                                                           => (string) $value,
        };
    }

    public function pdf(array $report, string $period, array $user): string
    {
        $options = new Options();
        $options->setDefaultFont('Helvetica');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('pdf/report', ['report' => $report, 'period' => $period, 'user' => $user]));
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }

    public function excel(array $report, string $period): string
    {
        $book  = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle(mb_substr($report['title'], 0, 31));
        $sheet->setCellValue('A1', 'TIKETIN – ' . $report['title']);
        $sheet->setCellValue('A2', $period);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        $col = 1;
        foreach ($report['columns'] as $label) {
            $sheet->setCellValue([$col++, 4], $label);
        }
        $last = $sheet->getCell([count($report['columns']), 4])->getColumn();
        $sheet->getStyle("A4:{$last}4")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A4:{$last}4")->getFill()->setFillType('solid')->getStartColor()->setRGB('123B72');

        $r = 5;
        foreach ($report['rows'] as $row) {
            $this->excelRow($sheet, $r++, $report['columns'], $row);
        }
        if ($report['totals']) {
            $sheet->setCellValue([1, $r], 'TOTAL');
            $this->excelRow($sheet, $r, array_intersect_key($report['columns'], $report['totals']), $report['totals'], array_keys($report['columns']));
            $sheet->getStyle("A{$r}:{$last}{$r}")->getFont()->setBold(true);
        }
        $c = 'A';
        foreach ($report['columns'] as $key => $label) {
            $max = mb_strlen($label);
            foreach ($report['rows'] as $row) {
                $max = max($max, mb_strlen(self::format($key, $row[$key])));
            }
            $sheet->getColumnDimension($c++)->setWidth(min(46, $max + 4));
        }
        $sheet->freezePane('A5');

        $tmp = tempnam(WRITEPATH . 'cache', 'xls');
        (new Xlsx($book))->save($tmp);
        $bytes = file_get_contents($tmp);
        unlink($tmp);

        return $bytes;
    }

    private function excelRow($sheet, int $r, array $columns, array $row, ?array $order = null): void
    {
        $order ??= array_keys($columns);

        foreach (array_keys($columns) as $key) {
            $pos = array_search($key, $order, true) + 1;
            if (self::isNumber($key)) {
                $sheet->setCellValue([$pos, $r], (float) $row[$key]);
                $sheet->getStyle([$pos, $r])->getNumberFormat()->setFormatCode('#,##0');
            } else {
                // Selalu teks eksplisit: mencegah formula injection.
                $sheet->setCellValueExplicit([$pos, $r], self::format($key, $row[$key]), DataType::TYPE_STRING);
            }
        }
    }
}
