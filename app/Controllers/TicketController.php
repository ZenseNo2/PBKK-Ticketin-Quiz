<?php

namespace App\Controllers;

use App\Services\DomainException;

/** Kategori tiket: harga, kuota, periode penjualan, batas pembelian. */
class TicketController extends BaseController
{
    public function index(): string
    {
        $b = db_connect()->table('ticket_categories t')->select('t.*, e.event_name')->join('events e', 'e.id = t.event_id')
            ->where('t.deleted_at', null)->where('e.deleted_at', null);
        service('access')->scopeByEvent($b, $this->user(), 'e.organizer_id');

        return view('admin/tickets/index', ['title' => 'Kategori Tiket', 'tickets' => $b->orderBy('e.event_date', 'DESC')->orderBy('t.price')->get()->getResultArray()]);
    }

    public function new(int $eventId): string
    {
        return view('admin/tickets/form', ['title' => 'Kategori Tiket Baru', 'event' => service('access')->managedEventOrFail($eventId), 'ticket' => null]);
    }

    public function edit(int $id): string
    {
        [$ticket, $event] = $this->find($id);

        return view('admin/tickets/form', ['title' => 'Ubah Kategori Tiket', 'event' => $event, 'ticket' => $ticket]);
    }

    public function create(int $eventId)
    {
        $event = service('access')->managedEventOrFail($eventId);
        $data  = $this->input();
        if ($data === null) {
            return $this->backWithErrors();
        }
        model('TicketCategoryModel')->insert($data + ['event_id' => $eventId]);
        $this->audit('ticket.create', $data['ticket_name'] . ' – ' . $event['event_name']);

        return redirect()->to('admin/events/' . $eventId)->with('success', 'Kategori tiket ditambahkan.');
    }

    public function update(int $id)
    {
        [, $event] = $this->find($id);
        $data      = $this->input();
        if ($data === null) {
            return $this->backWithErrors();
        }

        return $this->attempt(function () use ($id, $event, $data) {
            // Kunci baris agar kuota tidak turun di bawah stok yang sudah terpakai.
            service('booking')->atomic(static function () use ($id, $data) {
                $row = service('booking')->lockTicket($id);
                $min = $row['reserved_qty'] + $row['sold_qty'];
                if ($data['quota'] < $min) {
                    throw new DomainException("Kuota minimal $min, karena sebanyak itu sudah terjual atau direservasi.");
                }
                model('TicketCategoryModel')->update($id, $data);
            });
            $this->audit('ticket.update', $data['ticket_name'] . ' – ' . $event['event_name']);

            return redirect()->to('admin/events/' . $event['id'])->with('success', 'Kategori tiket disimpan.');
        });
    }

    public function toggle(int $id)
    {
        [$ticket, $event] = $this->find($id);
        $to               = $ticket['status'] === 'active' ? 'inactive' : 'active';
        model('TicketCategoryModel')->update($id, ['status' => $to]);
        $this->audit('ticket.toggle', $ticket['ticket_name'] . ' → ' . $to . ' – ' . $event['event_name']);

        return redirect()->back()->with('success', $ticket['ticket_name'] . ': ' . status_label($to)[0] . '.');
    }

    public function delete(int $id)
    {
        [$ticket, $event] = $this->find($id);
        if ($ticket['reserved_qty'] > 0) {
            return redirect()->back()->with('error', 'Masih ada tiket yang direservasi. Nonaktifkan dulu kategorinya.');
        }
        model('TicketCategoryModel')->delete($id); // soft delete, histori transaksi tetap utuh
        $this->audit('ticket.delete', $ticket['ticket_name'] . ' – ' . $event['event_name']);

        return redirect()->to('admin/events/' . $event['id'])->with('success', 'Kategori tiket dihapus.');
    }

    private function find(int $id): array
    {
        $ticket = model('TicketCategoryModel')->find($id) ?? $this->notFound('Kategori tiket tidak ditemukan.');

        return [$ticket, service('access')->managedEventOrFail((int) $ticket['event_id'])];
    }

    private function input(): ?array
    {
        $rules = [
            'ticket_name'   => ['label' => 'Nama', 'rules' => 'required|max_length[80]'],
            'description'   => ['label' => 'Keterangan', 'rules' => 'permit_empty|max_length[255]'],
            'price'         => ['label' => 'Harga', 'rules' => 'required|is_natural|less_than_equal_to[100000000]'],
            'quota'         => ['label' => 'Kuota', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[1000000]'],
            'max_per_order' => ['label' => 'Maksimal per pesanan', 'rules' => 'required|is_natural_no_zero|less_than_equal_to[20]'],
            'sale_start'    => ['label' => 'Mulai penjualan', 'rules' => 'required|valid_date'],
            'sale_end'      => ['label' => 'Akhir penjualan', 'rules' => 'required|valid_date'],
        ];
        if (! $this->validate($rules)) {
            return null;
        }
        $d = $this->request->getPost(array_keys($rules));

        foreach (['sale_start', 'sale_end'] as $k) {
            $d[$k] = date('Y-m-d H:i:s', strtotime($d[$k]));
        }
        if ($d['sale_end'] <= $d['sale_start']) {
            $this->validator->setError('sale_end', 'Akhir penjualan harus setelah mulai penjualan.');

            return null;
        }
        $d['status'] = $this->request->getPost('status') ? 'active' : 'inactive';

        return $d;
    }
}
