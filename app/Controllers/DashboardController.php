<?php

namespace App\Controllers;

class DashboardController extends BaseController
{
    /** Arahkan ke dashboard sesuai role. */
    public function index()
    {
        $area = ['customer' => 'customer', 'officer' => 'officer', 'organizer' => 'admin', 'admin' => 'admin'][$this->user()['role_name']];

        return redirect()->to($area . '/dashboard');
    }

    public function admin(): string
    {
        service('booking')->expireOverdue();
        $user  = $this->user();
        $stats = service('stats');

        return view('admin/dashboard', [
            'title'      => 'Dashboard',
            'user'       => $user,
            's'          => $stats->summary($user),
            'daily'      => $stats->daily($user),
            'popular'    => $stats->popular($user),
            'recent'     => $stats->recentBookings($user),
            'attendance' => $stats->attendance($user),
        ]);
    }

    public function customer(): string
    {
        service('booking')->expireOverdue();
        $id = $this->user()['id'];
        $db = db_connect();

        return view('customer/dashboard', [
            'title'   => 'Beranda Saya',
            'user'    => $this->user(),
            'pending' => $db->table('bookings b')->select('b.*, e.event_name, e.poster')->join('events e', 'e.id = b.event_id')
                ->where(['b.user_id' => $id, 'b.status' => 'Pending'])->orderBy('b.expired_at')->get()->getResultArray(),
            'next' => service('tickets')->query()->where(['b.user_id' => $id, 't.status' => 'Valid'])
                ->where('e.event_date >=', date('Y-m-d'))->orderBy('e.event_date')->orderBy('t.id')->get(1)->getRowArray(),
            'counts' => [
                'tickets'  => service('tickets')->query()->where('b.user_id', $id)->where('t.status', 'Valid')->countAllResults(),
                'bookings' => $db->table('bookings')->where('user_id', $id)->countAllResults(),
                'attended' => service('tickets')->query()->where('b.user_id', $id)->where('t.status', 'Used')->countAllResults(),
            ],
            'suggest' => model('EventModel')->withSummary()->where('events.status', 'published')
                ->where('events.event_date >=', date('Y-m-d'))->orderBy('events.event_date')->findAll(4),
        ]);
    }

    public function officer(): string
    {
        $user   = $this->user();
        $events = model('EventModel')->withSummary()->managedBy($user)->where('events.status', 'published')->orderBy('events.event_date')->findAll();

        foreach ($events as &$e) {
            $e['att'] = service('tickets')->attendance((int) $e['id']);
        }
        unset($e);
        $today = static fn (string $status) => db_connect()->table('check_ins')->where('officer_id', $user['id'])
            ->where('checkin_time >=', date('Y-m-d'))->where('status', $status)->countAllResults();

        return view('officer/dashboard', [
            'title'    => 'Petugas',
            'user'     => $user,
            'events'   => $events,
            'accepted' => $today('Accepted'),
            'rejected' => $today('Rejected'),
        ]);
    }
}
