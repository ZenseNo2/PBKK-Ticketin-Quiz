<?php $this->setVar('pageClass', 'page-narrow'); ?>
<?= $this->extend('layouts/admin') ?><?= $this->section('content') ?>
<header class="large-title"><h1>Pengaturan</h1></header>
<form method="post" action="<?= site_url('admin/settings') ?>" class="stack-lg"><?= csrf_field() ?><input type="hidden" name="_method" value="PUT">
  <div><p class="group-title">Aplikasi</p><div class="group"><?= field('app_name', 'Nama aplikasi', $cfg['app_name']) ?><?= field('support_email', 'Email bantuan', $cfg['support_email'], 'email') ?></div></div>
  <div><p class="group-title">Pemesanan</p><div class="group"><?= field('booking_expiry_minutes', 'Batas bayar (menit)', $cfg['booking_expiry_minutes'], 'number', ['attrs' => 'min="1" max="1440"']) ?><?= field('admin_fee', 'Biaya admin (Rp)', $cfg['admin_fee'], 'number', ['attrs' => 'min="0"']) ?></div><p class="group-note">Pesanan yang lewat batas bayar otomatis kedaluwarsa dan stoknya kembali.</p></div>
  <div><p class="group-title">Alur</p><div class="group"><label class="li"><span class="ico ico-orange"><i class="bi bi-hourglass-split"></i></span><span class="t">Acara perlu disetujui admin</span><input class="switch" type="checkbox" name="require_approval" value="1" <?= $cfg['require_approval'] === '1' ? 'checked' : '' ?>></label><label class="li"><span class="ico ico-blue"><i class="bi bi-envelope-fill"></i></span><span class="t">Kirim e-ticket lewat email</span><input class="switch" type="checkbox" name="send_email" value="1" <?= $cfg['send_email'] === '1' ? 'checked' : '' ?>></label></div></div>
  <div><p class="group-title">Tampilan di perangkat ini</p><div class="card-ios"><div class="seg seg-full"><button type="button" data-theme-set="light"><i class="bi bi-sun"></i> Terang</button><button type="button" data-theme-set="dark"><i class="bi bi-moon"></i> Gelap</button><button type="button" data-theme-set="auto"><i class="bi bi-circle-half"></i> Otomatis</button></div></div></div>
  <button class="btn-ios btn-full">Simpan</button>
</form>
<?= $this->endSection() ?>
