<?php

namespace App\Controllers;

class ETicketController extends BaseController
{
    public function index(): string
    {
        $past = $this->request->getGet('tab') === 'past';
        $q    = service('tickets')->query()->where('b.user_id', $this->user()['id']);
        $past
            ? $q->groupStart()->where('e.event_date <', date('Y-m-d'))->orWhereIn('t.status', ['Used', 'Cancelled'])->groupEnd()->orderBy('e.event_date', 'DESC')
            : $q->where('e.event_date >=', date('Y-m-d'))->where('t.status', 'Valid')->orderBy('e.event_date');

        return view('customer/tickets', ['title' => 'Tiket Saya', 'tickets' => $q->orderBy('t.id')->get()->getResultArray(), 'past' => $past]);
    }

    public function show(string $code): string
    {
        $t = $this->own($code);

        return view('customer/ticket_detail', ['title' => 'E-Ticket', 't' => $t, 'qr' => service('qrcode')->dataUri($t['qr_token'])]);
    }

    public function pdf(string $code)
    {
        $t = $this->own($code);

        return $this->file(service('tickets')->pdf([$t]), 'e-ticket-' . $t['ticket_code'] . '.pdf');
    }

    /** Semua tiket satu pesanan dalam satu PDF. */
    public function bookingPdf(string $bookingCode)
    {
        $tickets = service('tickets')->query()->where(['b.booking_code' => $bookingCode, 'b.user_id' => $this->user()['id']])->orderBy('t.id')->get()->getResultArray();
        if ($tickets === []) {
            $this->notFound('Tiket belum terbit.');
        }

        return $this->file(service('tickets')->pdf($tickets), 'e-ticket-' . $bookingCode . '.pdf');
    }

    public function adminIndex(): string
    {
        $q = service('tickets')->query();
        service('access')->scopeByEvent($q, $this->user(), 'e.organizer_id');
        $status = (string) $this->request->getGet('status');
        if ($status !== '') {
            $q->where('t.status', $status);
        }

        return view('admin/etickets/index', ['title' => 'E-Ticket', 'tickets' => $q->orderBy('t.id', 'DESC')->limit(1000)->get()->getResultArray(), 'status' => $status]);
    }

    private function own(string $code): array
    {
        return service('tickets')->query()->where(['t.ticket_code' => $code, 'b.user_id' => $this->user()['id']])->get()->getRowArray()
            ?? $this->notFound('Tiket tidak ditemukan.');
    }
}
