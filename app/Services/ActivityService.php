<?php

namespace App\Services;

/** Audit log aktivitas penting (NFR-015). */
class ActivityService
{
    public function log(string $activity, string $description = '', ?int $userId = null): void
    {
        db_connect()->table('activity_logs')->insert([
            'user_id'     => $userId ?? (session('user_id') ?: null),
            'activity'    => $activity,
            'description' => mb_substr($description, 0, 500),
            'ip_address'  => is_cli() ? 'cli' : service('request')->getIPAddress(),
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }
}
