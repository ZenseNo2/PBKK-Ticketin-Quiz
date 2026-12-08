<?php

/** Helper tampilan & akses umum TIKETIN. */

if (! function_exists('current_user')) {
    /** Pengguna yang sedang login (selalu dibaca ulang dari DB agar status/role terkini). */
    function current_user(): ?array
    {
        static $cache = [];
        $id = session('user_id');
        if (! $id) {
            return null;
        }
        if (! isset($cache[$id]) || ENVIRONMENT === 'testing') {
            $cache[$id] = model('UserModel', false)->withRole()->where('users.id', $id)->where('users.status', 'active')->first();
        }

        return $cache[$id];
    }
}

if (! function_exists('setting')) {
    function setting(string $key, ?string $default = null): ?string
    {
        return service('settings')->get($key, $default);
    }
}

if (! function_exists('rupiah')) {
    function rupiah($n): string
    {
        return 'Rp' . number_format((float) $n, 0, ',', '.');
    }
}

if (! function_exists('rupiah_short')) {
    function rupiah_short($n): string
    {
        $n = (float) $n;

        return match (true) {
            $n >= 1e9 => 'Rp' . rtrim(rtrim(number_format($n / 1e9, 2, ',', '.'), '0'), ',') . ' M',
            $n >= 1e6 => 'Rp' . rtrim(rtrim(number_format($n / 1e6, 1, ',', '.'), '0'), ',') . ' jt',
            default   => rupiah($n),
        };
    }
}

if (! function_exists('harga')) {
    function harga($n): string
    {
        return (float) $n <= 0 ? 'Gratis' : rupiah($n);
    }
}

if (! function_exists('tgl')) {
    /** Format tanggal Indonesia. $style: long | short | full | day */
    function tgl(?string $date, string $style = 'long', bool $time = false): string
    {
        if (! $date) {
            return '—';
        }
        $ts     = strtotime($date);
        $hari   = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulan  = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $pendek = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $n      = (int) date('n', $ts);
        $out    = match ($style) {
            'full'  => $hari[(int) date('w', $ts)] . ', ' . date('j', $ts) . ' ' . $bulan[$n] . ' ' . date('Y', $ts),
            'short' => date('j', $ts) . ' ' . $pendek[$n] . ' ' . date('Y', $ts),
            'day'   => date('j', $ts) . ' ' . $pendek[$n],
            'month' => $pendek[$n],
            default => date('j', $ts) . ' ' . $bulan[$n] . ' ' . date('Y', $ts),
        };

        return $time ? $out . ', ' . date('H.i', $ts) : $out;
    }
}

if (! function_exists('jam')) {
    function jam(?string $t): string
    {
        return $t ? str_replace(':', '.', substr($t, 0, 5)) : '';
    }
}

if (! function_exists('status_label')) {
    function status_label(string $s): array
    {
        // [label, warna, ikon]
        return [
            'Pending'         => ['Menunggu', 'orange', 'clock-fill'],
            'Paid'            => ['Lunas', 'green', 'check-circle-fill'],
            'Failed'          => ['Gagal', 'red', 'x-circle-fill'],
            'Expired'         => ['Kedaluwarsa', 'gray', 'hourglass-bottom'],
            'Cancelled'       => ['Dibatalkan', 'gray', 'slash-circle-fill'],
            'Refunded'        => ['Dana kembali', 'purple', 'arrow-counterclockwise'],
            'Valid'           => ['Valid', 'green', 'check-circle-fill'],
            'Used'            => ['Sudah dipakai', 'blue', 'person-check-fill'],
            'Accepted'        => ['Diterima', 'green', 'check-circle-fill'],
            'Rejected'        => ['Ditolak', 'red', 'x-circle-fill'],
            'draft'           => ['Draf', 'gray', 'pencil-fill'],
            'pending_review'  => ['Perlu persetujuan', 'orange', 'hourglass-split'],
            'published'       => ['Terbit', 'green', 'broadcast'],
            'archived'        => ['Arsip', 'purple', 'archive-fill'],
            'active'          => ['Aktif', 'green', 'check-circle-fill'],
            'inactive'        => ['Nonaktif', 'gray', 'pause-circle-fill'],
        ][$s] ?? [$s, 'gray', 'circle-fill'];
    }
}

if (! function_exists('badge')) {
    function badge(string $status): string
    {
        [$label, $color, $icon] = status_label($status);

        return '<span class="pill pill-' . $color . '"><i class="bi bi-' . $icon . '" aria-hidden="true"></i>' . esc($label) . '</span>';
    }
}

if (! function_exists('role_label')) {
    function role_label(string $r): string
    {
        return ['admin' => 'Super Admin', 'organizer' => 'Event Organizer', 'officer' => 'Ticket Officer', 'customer' => 'Customer'][$r] ?? $r;
    }
}

if (! function_exists('poster_url')) {
    function poster_url(?string $file): string
    {
        return $file && is_file(FCPATH . 'uploads/posters/' . $file)
            ? base_url('uploads/posters/' . $file)
            : base_url('assets/img/poster-default.svg');
    }
}

if (! function_exists('pay_method')) {
    function pay_method(string $key): array
    {
        return config('Payment')->methods[$key] ?? ['label' => $key, 'desc' => '', 'icon' => 'credit-card', 'color' => 'gray'];
    }
}

if (! function_exists('initials')) {
    function initials(string $name): string
    {
        $p = preg_split('/\s+/', trim($name));

        return mb_strtoupper(mb_substr($p[0] ?? '', 0, 1) . (count($p) > 1 ? mb_substr(end($p), 0, 1) : ''));
    }
}

if (! function_exists('asset')) {
    /** URL aset dengan versi agar cache browser ikut berganti. */
    function asset(string $path): string
    {
        $file = FCPATH . 'assets/' . $path;

        return base_url('assets/' . $path) . (is_file($file) ? '?v=' . filemtime($file) : '');
    }
}

if (! function_exists('is_active')) {
    function is_active(string ...$prefixes): string
    {
        $path = trim(uri_string(), '/');

        foreach ($prefixes as $p) {
            if ($p === $path || ($p !== '' && str_starts_with($path . '/', $p . '/'))) {
                return 'active';
            }
        }

        return '';
    }
}

if (! function_exists('partial')) {
    /** Render partial terisolasi (variabelnya tidak bocor ke view lain). */
    function partial(string $__name, array $__data = []): string
    {
        extract($__data, EXTR_SKIP);
        ob_start();
        include APPPATH . 'Views/partials/' . $__name . '.php';

        return ob_get_clean();
    }
}

if (! function_exists('field')) {
    function field(string $name, string $label, $value = '', string $type = 'text', array $opt = []): string
    {
        return partial('field', ['name' => $name, 'label' => $label, 'value' => $value, 'type' => $type] + $opt);
    }
}
