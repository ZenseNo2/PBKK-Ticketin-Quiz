<?php

namespace App\Controllers;

/** Pemindaian & validasi tiket. */
class ValidationController extends BaseController
{
    public function index(): string
    {
        $events  = model('EventModel')->withSummary()->managedBy($this->user())->where('events.status', 'published')->orderBy('events.event_date')->findAll();
        $wanted  = (int) $this->request->getGet('event');
        $current = array_values(array_filter($events, static fn ($e) => (int) $e['id'] === $wanted))[0] ?? $events[0] ?? null;

        return view('officer/scan', [
            'title'   => 'Pindai Tiket',
            'events'  => $events,
            'current' => $current,
            'att'     => $current ? service('tickets')->attendance((int) $current['id']) : null,
            'recent'  => $current ? $this->rows((int) $current['id'], 6) : [],
        ]);
    }

    /** POST {event_id, code} */
    public function check()
    {
        $event = model('EventModel')->find((int) $this->request->getPost('event_id'));
        if (! $event || ! service('access')->canValidateEvent($this->user(), $event)) {
            return $this->response->setStatusCode(403)->setJSON(['message' => 'Anda tidak ditugaskan pada acara ini.']);
        }
        $r = service('tickets')->checkIn((string) $this->request->getPost('code'), (int) $event['id'], $this->user());
        $t = $r['ticket'];

        return $this->response->setJSON([
            'ok'         => $r['ok'],
            'reason'     => $r['reason'],
            'message'    => $r['message'],
            'ticket'     => $t ? ['name' => $t['attendee_name'], 'type' => $t['ticket_name'], 'code' => $t['ticket_code'], 'checkin' => $t['checkin_time'] ? tgl($t['checkin_time'], 'short', true) : null] : null,
            'attendance' => service('tickets')->attendance((int) $event['id']),
        ]);
    }

    public function history(): string
    {
        return view('officer/history', ['title' => 'Riwayat Check-in', 'rows' => $this->rows(null, 500)]);
    }

    /** Riwayat validasi: officer melihat miliknya, organizer event miliknya, admin semua. */
    private function rows(?int $eventId, int $limit): array
    {
        $user = $this->user();
        $b    = db_connect()->table('check_ins ci')
            ->select('ci.*, t.attendee_name, t.ticket_code, tc.ticket_name, e.event_name, u.name AS officer_name')
            ->join('e_tickets t', 't.id = ci.e_ticket_id')->join('booking_items bi', 'bi.id = t.booking_item_id')
            ->join('ticket_categories tc', 'tc.id = bi.ticket_category_id')->join('events e', 'e.id = ci.event_id')->join('users u', 'u.id = ci.officer_id');
        if ($user['role_name'] === 'officer') {
            $b->where('ci.officer_id', $user['id']);
        } else {
            service('access')->scopeByEvent($b, $user, 'e.organizer_id');
        }
        if ($eventId) {
            $b->where('ci.event_id', $eventId);
        }

        return $b->orderBy('ci.id', 'DESC')->limit($limit)->get()->getResultArray();
    }
}
