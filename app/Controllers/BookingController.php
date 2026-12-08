<?php

namespace App\Controllers;

use App\Services\BookingService;

class BookingController extends BaseController
{
    // ---------- Customer ----------

    /** Form checkout: ?qty[ticketId]=n */
    public function checkout(string $slug)
    {
        $event = model('EventModel')->withSummary()->where('events.slug', $slug)->where('events.status', 'published')->first() ?? $this->notFound('Acara tidak ditemukan.');
        $want  = array_filter(array_map('intval', (array) $this->request->getGet('qty')), static fn ($q) => $q > 0);
        $lines = [];
        $sub   = 0;

        foreach (model('TicketCategoryModel')->where('event_id', $event['id'])->orderBy('price')->findAll() as $t) {
            $qty = min($want[$t['id']] ?? 0, (int) $t['max_per_order'], BookingService::available($t));
            if ($qty > 0 && BookingService::saleState($t) === 'on_sale') {
                $lines[] = $t + ['qty' => $qty];
                $sub += $t['price'] * $qty;
            }
        }
        if ($lines === []) {
            return redirect()->to('events/' . $slug)->with('error', 'Pilih minimal satu tiket yang masih tersedia.');
        }

        return view('customer/checkout', [
            'title'  => 'Checkout',
            'event'  => $event,
            'lines'  => $lines,
            'totals' => BookingService::total($sub, (float) setting('admin_fee')),
            'user'   => $this->user(),
        ]);
    }

    public function store()
    {
        $rules = [
            'event_id'           => 'required|is_natural_no_zero',
            'buyer_name'         => ['label' => 'Nama pemesan', 'rules' => 'required|min_length[3]|max_length[120]'],
            'buyer_email'        => ['label' => 'Email pemesan', 'rules' => 'required|valid_email|max_length[190]'],
            'buyer_phone'        => ['label' => 'Nomor HP', 'rules' => 'required|regex_match[/^[0-9+\- ]{8,20}$/]', 'errors' => ['regex_match' => 'Nomor HP tidak valid.']],
            'attendees'          => ['label' => 'Data peserta', 'rules' => 'required'],
            'attendees.*.*.name' => ['label' => 'Nama peserta', 'rules' => 'required|min_length[3]|max_length[120]'],
            'attendees.*.*.email' => ['label' => 'Email peserta', 'rules' => 'permit_empty|valid_email|max_length[190]'],
        ];
        if (! $this->validate($rules)) {
            return $this->backWithErrors();
        }
        $event = model('EventModel')->find((int) $this->request->getPost('event_id')) ?? $this->notFound('Acara tidak ditemukan.');

        $attendees = $qty = [];

        foreach ((array) $this->request->getPost('attendees') as $ticketId => $list) {
            foreach ((array) $list as $a) {
                $attendees[(int) $ticketId][] = ['name' => trim((string) ($a['name'] ?? '')), 'email' => strtolower(trim((string) ($a['email'] ?? '')))];
            }
            $qty[(int) $ticketId] = count($attendees[(int) $ticketId] ?? []);
        }

        return $this->attempt(function () use ($event, $qty, $attendees) {
            $booking = service('booking')->create($this->user(), $event, $qty, $attendees, [
                'name'  => trim($this->request->getPost('buyer_name')),
                'email' => strtolower(trim($this->request->getPost('buyer_email'))),
                'phone' => trim($this->request->getPost('buyer_phone')),
            ]);

            return redirect()->to('customer/bookings/' . $booking['booking_code'])->with('success', 'Booking dibuat. Selesaikan pembayaran sebelum waktu habis.');
        });
    }

    public function index(): string
    {
        service('booking')->expireOverdue();
        $status = (string) $this->request->getGet('status');
        $b      = db_connect()->table('bookings b')
            ->select('b.*, e.event_name, e.poster, e.event_date, (SELECT SUM(quantity) FROM booking_items WHERE booking_id = b.id) AS qty', false)
            ->join('events e', 'e.id = b.event_id')->where('b.user_id', $this->user()['id']);
        if ($status === 'other') {
            $b->whereIn('b.status', ['Expired', 'Cancelled', 'Refunded']);
        } elseif ($status !== '') {
            $b->where('b.status', $status);
        }

        return view('customer/bookings', ['title' => 'Riwayat Pesanan', 'bookings' => $b->orderBy('b.id', 'DESC')->get()->getResultArray(), 'status' => $status]);
    }

    public function show(string $code): string
    {
        service('booking')->expireOverdue();
        $booking = $this->own($code);
        $db      = db_connect();

        return view('customer/booking_detail', [
            'title'    => 'Detail Pesanan',
            'b'        => $booking,
            'items'    => service('booking')->items((int) $booking['id']),
            'payments' => $db->table('payments')->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->get()->getResultArray(),
            'tickets'  => service('tickets')->query()->where('b.id', $booking['id'])->orderBy('t.id')->get()->getResultArray(),
        ]);
    }

    public function cancel(string $code)
    {
        $booking = $this->own($code);

        return $this->attempt(static function () use ($booking) {
            service('booking')->cancel($booking);

            return redirect()->to('customer/bookings/' . $booking['booking_code'])->with('success', 'Booking dibatalkan dan stok dikembalikan.');
        });
    }

    private function own(string $code): array
    {
        $b = service('booking')->findByCode($code);
        if (! $b || (int) $b['user_id'] !== (int) $this->user()['id']) {
            $this->notFound('Booking tidak ditemukan.');
        }

        return $b;
    }

    // ---------- Pengelola ----------

    public function adminIndex(): string
    {
        service('booking')->expireOverdue();
        $status = (string) $this->request->getGet('status');
        $b      = db_connect()->table('bookings b')
            ->select('b.*, e.event_name, (SELECT SUM(quantity) FROM booking_items WHERE booking_id = b.id) AS qty', false)
            ->join('events e', 'e.id = b.event_id');
        service('access')->scopeByEvent($b, $this->user(), 'e.organizer_id');
        if ($status !== '') {
            $b->where('b.status', $status);
        }

        return view('admin/bookings/index', ['title' => 'Pesanan', 'bookings' => $b->orderBy('b.id', 'DESC')->limit(1000)->get()->getResultArray(), 'status' => $status]);
    }

    public function adminShow(string $code): string
    {
        $booking = service('booking')->findByCode($code);
        if (! $booking || ! service('access')->canManageEvent($this->user(), $booking)) {
            $this->notFound('Booking tidak ditemukan.');
        }

        return view('admin/bookings/show', [
            'title'    => 'Detail Pesanan',
            'b'        => $booking,
            'items'    => service('booking')->items((int) $booking['id']),
            'payments' => db_connect()->table('payments')->where('booking_id', $booking['id'])->orderBy('id', 'DESC')->get()->getResultArray(),
            'tickets'  => service('tickets')->query()->where('b.id', $booking['id'])->orderBy('t.id')->get()->getResultArray(),
        ]);
    }
}
