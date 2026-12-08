<?php

namespace App\Controllers;

use App\Services\DomainException;

class EventController extends BaseController
{
    // ---------- Publik ----------

    public function index(): string
    {
        $q        = trim((string) $this->request->getGet('q'));
        $category = (int) $this->request->getGet('category');
        $when     = (string) $this->request->getGet('when');
        $sort     = (string) $this->request->getGet('sort');

        $m = model('EventModel')->withSummary()->where('events.status', 'published')->where('events.event_date >=', date('Y-m-d'));
        if ($q !== '') {
            $m->groupStart()->like('events.event_name', $q)->orLike('events.venue', $q)->orLike('events.address', $q)->groupEnd();
        }
        if ($category) {
            $m->where('events.category_id', $category);
        }
        if ($when === 'week') {
            $m->where('events.event_date <=', date('Y-m-d', strtotime('+7 days')));
        } elseif ($when === 'month') {
            $m->where('events.event_date <=', date('Y-m-d', strtotime('+30 days')));
        }
        match ($sort) {
            'price'   => $m->orderBy('min_price'),
            'popular' => $m->orderBy('sold', 'DESC'),
            default   => $m->orderBy('events.event_date'),
        };

        return view('public/events', [
            'title'      => 'Jelajah Acara',
            'events'     => $m->paginate(12),
            'pager'      => $m->pager,
            'categories' => model('EventCategoryModel')->orderBy('id')->findAll(),
            'f'          => compact('q', 'category', 'when', 'sort'),
        ]);
    }

    public function show(string $slug): string
    {
        service('booking')->expireOverdue();
        $event = model('EventModel')->withSummary()->where('events.slug', $slug)->first();
        $user  = current_user();
        // Event belum terbit hanya dapat dipratinjau pengelolanya.
        if (! $event || ($event['status'] !== 'published' && ! ($user && service('access')->canManageEvent($user, $event)))) {
            $this->notFound('Acara tidak ditemukan.');
        }

        return view('public/event_detail', [
            'title'   => $event['event_name'],
            'event'   => $event,
            'tickets' => model('TicketCategoryModel')->where('event_id', $event['id'])->where('status', 'active')->orderBy('price')->findAll(),
            'user'    => $user,
        ]);
    }

    // ---------- Pengelolaan ----------

    public function adminIndex(): string
    {
        $status = (string) $this->request->getGet('status');
        $m      = model('EventModel')->withSummary()->managedBy($this->user());
        if ($status !== '') {
            $m->where('events.status', $status);
        }

        return view('admin/events/index', ['title' => 'Acara', 'events' => $m->orderBy('events.event_date', 'DESC')->findAll(), 'status' => $status]);
    }

    public function manage(int $id): string
    {
        service('access')->managedEventOrFail($id);
        $event = model('EventModel')->withSummary()->find($id);

        return view('admin/events/manage', [
            'title'    => 'Kelola Acara',
            'event'    => $event,
            'tickets'  => model('TicketCategoryModel')->where('event_id', $id)->orderBy('price')->findAll(),
            'officers' => db_connect()->table('event_officers eo')->select('eo.*, u.name, u.email')->join('users u', 'u.id = eo.officer_id')->where('eo.event_id', $id)->get()->getResultArray(),
            'available_officers' => model('UserModel')->withRole()->where('roles.role_name', 'officer')->where('users.status', 'active')
                ->where('users.id NOT IN (SELECT officer_id FROM event_officers WHERE event_id = ' . $id . ')', null, false)->findAll(),
            'attendance' => service('tickets')->attendance($id),
            'revenue'    => (float) (db_connect()->table('bookings')->selectSum('subtotal')->where(['event_id' => $id, 'status' => 'Paid'])->get()->getRow('subtotal') ?? 0),
        ]);
    }

    public function new(): string
    {
        return view('admin/events/form', $this->formData('Acara Baru', null));
    }

    public function edit(int $id): string
    {
        return view('admin/events/form', $this->formData('Ubah Acara', service('access')->managedEventOrFail($id)));
    }

    public function create()
    {
        return $this->save(null);
    }

    public function update(int $id)
    {
        return $this->save(service('access')->managedEventOrFail($id));
    }

    /** Hapus bila belum pernah dipesan; jika sudah ada histori transaksi, arsipkan. */
    public function delete(int $id)
    {
        $event = service('access')->managedEventOrFail($id);
        $has   = model('BookingModel')->where('event_id', $id)->countAllResults() > 0;
        if ($has) {
            model('EventModel')->update($id, ['status' => 'archived']);
            $this->audit('event.archive', $event['event_name']);

            return redirect()->to('admin/events')->with('success', 'Acara punya transaksi, jadi diarsipkan.');
        }
        model('EventModel')->delete($id);
        $this->audit('event.delete', $event['event_name']);

        return redirect()->to('admin/events')->with('success', 'Acara dihapus.');
    }

    /** Ubah status publikasi, termasuk alur persetujuan admin. */
    public function status(int $id)
    {
        $event = service('access')->managedEventOrFail($id);
        $to    = (string) $this->request->getPost('status');
        $admin = $this->user()['role_name'] === 'admin';

        return $this->attempt(function () use ($event, $to, $admin, $id) {
            if (! in_array($to, ['draft', 'published', 'archived'], true)) {
                throw new DomainException('Status tidak dikenal.');
            }
            if ($to === 'published') {
                $n = model('TicketCategoryModel')->where(['event_id' => $id, 'status' => 'active'])->countAllResults();
                if ($n === 0) {
                    throw new DomainException('Tambahkan minimal satu kategori tiket aktif sebelum menerbitkan.');
                }
                if (! $admin && setting('require_approval') === '1' && $event['status'] !== 'published') {
                    $to = 'pending_review';
                }
            }
            model('EventModel')->update($id, ['status' => $to]);
            $this->audit('event.status', $event['event_name'] . ' → ' . $to);

            return redirect()->back()->with('success', $to === 'pending_review' ? 'Acara dikirim untuk persetujuan admin.' : 'Status acara: ' . status_label($to)[0] . '.');
        });
    }

    public function addOfficer(int $id)
    {
        $event   = service('access')->managedEventOrFail($id);
        $officer = model('UserModel')->withRole()->where('roles.role_name', 'officer')->where('users.status', 'active')->find((int) $this->request->getPost('officer_id'));
        if (! $officer) {
            return redirect()->back()->with('error', 'Pilih petugas yang aktif.');
        }
        db_connect()->table('event_officers')->ignore(true)->insert(['event_id' => $id, 'officer_id' => $officer['id'], 'assigned_at' => date('Y-m-d H:i:s')]);
        $this->audit('event.officer_add', $officer['name'] . ' → ' . $event['event_name']);

        return redirect()->back()->with('success', $officer['name'] . ' ditugaskan.');
    }

    public function removeOfficer(int $id, int $officerId)
    {
        $event = service('access')->managedEventOrFail($id);
        model('EventOfficerModel')->where(['event_id' => $id, 'officer_id' => $officerId])->delete();
        $this->audit('event.officer_remove', 'Petugas #' . $officerId . ' dilepas dari ' . $event['event_name']);

        return redirect()->back()->with('success', 'Petugas dilepas dari acara.');
    }

    private function formData(string $title, ?array $event): array
    {
        return [
            'title'      => $title,
            'event'      => $event,
            'categories' => model('EventCategoryModel')->orderBy('category_name')->findAll(),
            'organizers' => $this->user()['role_name'] === 'admin'
                ? model('UserModel')->withRole()->whereIn('roles.role_name', ['organizer', 'admin'])->where('users.status', 'active')->orderBy('users.name')->findAll()
                : [],
        ];
    }

    private function save(?array $event)
    {
        $rules = [
            'event_name'  => ['label' => 'Nama acara', 'rules' => 'required|min_length[4]|max_length[160]'],
            'category_id' => ['label' => 'Kategori', 'rules' => 'required|is_not_unique[event_categories.id]'],
            'description' => ['label' => 'Deskripsi', 'rules' => 'permit_empty|max_length[8000]'],
            'event_date'  => ['label' => 'Tanggal', 'rules' => 'required|valid_date[Y-m-d]'],
            'start_time'  => ['label' => 'Jam mulai', 'rules' => 'required|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]'],
            'end_time'    => ['label' => 'Jam selesai', 'rules' => 'required|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]'],
            'venue'       => ['label' => 'Lokasi', 'rules' => 'required|max_length[160]'],
            'address'     => ['label' => 'Alamat', 'rules' => 'required|max_length[255]'],
        ];
        $poster = $this->request->getFile('poster');
        $hasNew = $poster && $poster->getError() !== UPLOAD_ERR_NO_FILE;
        if ($hasNew) {
            $rules['poster'] = ['label' => 'Poster', 'rules' => 'uploaded[poster]|max_size[poster,3072]|is_image[poster]|mime_in[poster,image/jpeg,image/png,image/webp]|ext_in[poster,jpg,jpeg,png,webp]'];
        }
        if (! $this->validate($rules)) {
            return $this->backWithErrors();
        }
        $data = $this->request->getPost(['event_name', 'category_id', 'description', 'event_date', 'start_time', 'end_time', 'venue', 'address']);
        if ($data['end_time'] <= $data['start_time']) {
            return redirect()->back()->withInput()->with('errors', ['end_time' => 'Jam selesai harus setelah jam mulai.']);
        }

        $user = $this->user();
        if ($user['role_name'] === 'admin') {
            $organizer            = model('UserModel')->withRole()->whereIn('roles.role_name', ['organizer', 'admin'])->find((int) $this->request->getPost('organizer_id'));
            $data['organizer_id'] = $organizer['id'] ?? $event['organizer_id'] ?? $user['id'];
        } elseif (! $event) {
            $data['organizer_id'] = $user['id'];
        }
        if ($hasNew) {
            $ext            = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$poster->getMimeType()];
            $data['poster'] = bin2hex(random_bytes(16)) . '.' . $ext; // nama acak, ekstensi dari MIME asli
            $poster->move(FCPATH . 'uploads/posters', $data['poster']);
            if ($event && $event['poster'] && is_file(FCPATH . 'uploads/posters/' . $event['poster'])) {
                unlink(FCPATH . 'uploads/posters/' . $event['poster']);
            }
        }

        $model = model('EventModel');
        if ($event) {
            $model->update($event['id'], $data);
            $this->audit('event.update', $data['event_name']);

            return redirect()->to('admin/events/' . $event['id'])->with('success', 'Perubahan acara disimpan.');
        }
        $data['slug']   = $model->uniqueSlug($data['event_name']);
        $data['status'] = 'draft';
        $id             = $model->insert($data);
        $this->audit('event.create', $data['event_name']);

        return redirect()->to('admin/events/' . $id)->with('success', 'Acara tersimpan sebagai draf. Tambahkan kategori tiket lalu terbitkan.');
    }
}
