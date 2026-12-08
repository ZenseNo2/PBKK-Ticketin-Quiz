<?php

namespace App\Services;

/** Konfigurasi aplikasi yang dapat diubah admin. */
class SettingService
{
    public const DEFAULTS = [
        'app_name'               => 'TIKETIN',
        'support_email'          => 'bantuan@tiketin.test',
        'booking_expiry_minutes' => '15',
        'admin_fee'              => '5000',
        'require_approval'       => '1',
        'send_email'             => '1',
    ];

    private ?array $cache = null;

    public function all(): array
    {
        if ($this->cache === null) {
            $rows        = db_connect()->table('settings')->get()->getResultArray();
            $this->cache = array_merge(self::DEFAULTS, array_column($rows, 'setting_value', 'setting_key'));
        }

        return $this->cache;
    }

    public function get(string $key, ?string $default = null): ?string
    {
        return $this->all()[$key] ?? $default;
    }

    public function set(string $key, string $value): void
    {
        db_connect()->table('settings')->replace(['setting_key' => $key, 'setting_value' => $value]);
        $this->cache = null;
    }
}
