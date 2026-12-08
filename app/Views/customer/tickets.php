<?= $this->extend('layouts/customer') ?><?= $this->section('content') ?>
<header class="large-title"><h1>Tiket saya</h1><div class="seg"><a class="<?= $past ? '' : 'active' ?>" href="<?= site_url('customer/tickets') ?>">Aktif</a><a class="<?= $past ? 'active' : '' ?>" href="<?= site_url('customer/tickets?tab=past') ?>">Riwayat</a></div></header>
<?php if ($tickets): ?><div class="pass-grid-list"><?php foreach ($tickets as $t): ?><?= partial('pass_mini', ['t' => $t]) ?><?php endforeach ?></div>
<?php else: ?><div class="card-ios empty"><i class="bi bi-ticket-perforated"></i><h3><?= $past ? 'Belum ada riwayat' : 'Belum ada tiket aktif' ?></h3><span>Tiket muncul setelah pembayaran lunas.</span><a class="btn-ios btn-sm" href="<?= site_url('events') ?>">Cari acara</a></div><?php endif ?>
<?= $this->endSection() ?>
