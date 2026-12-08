<?php
/** Menu portal sesuai role. Kembalikan array lewat $GLOBALS agar dipakai sidebar & sheet. */
$u     = current_user();
$role  = $u['role_name'];
$badge = $role === 'officer' ? ['verify' => 0, 'review' => 0] : service('stats')->summary($u);
$nav   = $role === 'officer' ? [
    'Petugas' => [['officer/dashboard', 'Beranda', 'house-door-fill', 'blue', 0], ['officer/scan', 'Pindai tiket', 'qr-code-scan', 'green', 0], ['officer/history', 'Riwayat check-in', 'clock-history', 'orange', 0]],
] : array_filter([
    'Ringkasan' => [['admin/dashboard', 'Dashboard', 'bar-chart-fill', 'blue', 0]],
    'Acara'     => array_values(array_filter([
        ['admin/events', 'Acara', 'calendar-event-fill', 'red', $role === 'admin' ? $badge['review'] : 0],
        ['admin/ticket-categories', 'Kategori tiket', 'ticket-perforated-fill', 'orange', 0],
        $role === 'admin' ? ['admin/categories', 'Kategori acara', 'tags-fill', 'purple', 0] : null,
    ])),
    'Transaksi' => [['admin/bookings', 'Pesanan', 'bag-fill', 'indigo', 0], ['admin/payments', 'Pembayaran', 'credit-card-fill', 'green', $badge['verify']], ['admin/e-tickets', 'E-ticket', 'qr-code', 'teal', 0]],
    'Kehadiran' => [['officer/scan', 'Pindai tiket', 'qr-code-scan', 'green', 0], ['officer/history', 'Riwayat check-in', 'clock-history', 'orange', 0]],
    'Laporan'   => [['admin/reports', 'Laporan', 'file-earmark-bar-graph-fill', 'blue', 0]],
    'Sistem'    => $role === 'admin' ? [['admin/users', 'Pengguna', 'people-fill', 'pink', 0], ['admin/activity', 'Log aktivitas', 'list-check', 'gray', 0], ['admin/settings', 'Pengaturan', 'gear-fill', 'gray', 0]] : null,
]);
return $nav;
