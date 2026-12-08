<?php

namespace App\Services;

use CodeIgniter\Exceptions\PageNotFoundException;

/** Otorisasi berbasis kepemilikan data: organizer & officer hanya mengakses event miliknya. */
class AccessService
{
    public function canManageEvent(array $user, array $event): bool
    {
        return $user['role_name'] === 'admin'
            || ($user['role_name'] === 'organizer' && (int) $event['organizer_id'] === (int) $user['id']);
    }

    public function canValidateEvent(array $user, array $event): bool
    {
        if ($this->canManageEvent($user, $event)) {
            return true;
        }

        return $user['role_name'] === 'officer'
            && model('EventOfficerModel')->where(['event_id' => $event['id'], 'officer_id' => $user['id']])->countAllResults() > 0;
    }

    /** Ambil event yang boleh dikelola; di luar kewenangan dianggap tidak ada (404). */
    public function managedEventOrFail(int $id): array
    {
        $event = model('EventModel')->find($id);
        if (! $event || ! $this->canManageEvent(current_user(), $event)) {
            throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        return $event;
    }

    /** Batasi query (yang punya kolom event_id/organizer) ke event kelolaan pengguna. */
    public function scopeByEvent($builder, array $user, string $column = 'events.organizer_id')
    {
        if ($user['role_name'] === 'organizer') {
            $builder->where($column, $user['id']);
        } elseif ($user['role_name'] !== 'admin') {
            $builder->where('1 = 0', null, false);
        }

        return $builder;
    }
}
