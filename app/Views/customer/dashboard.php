<?= $this->extend('layouts/customer') ?><?= $this->section('content') ?>
<header class="large-title"><div><h1>Halo, <?= esc(strtok($user['name'], ' ')) ?></h1><p><?= tgl(date('Y-m-d'), 'full') ?></p></div></header>
<div class="stack-lg">
  <?php foreach ($pending as $b): ?><a class="notice warn" href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>"><i class="bi bi-clock-fill"></i><span class="grow"><b class="d-block">Selesaikan pembayaran <?= esc($b['event_name']) ?></b><?= rupiah($b['total_amount']) ?> · sisa waktu <span class="timer" data-countdown="<?= strtotime($b['expired_at']) - time() ?>"></span></span><i class="bi bi-chevron-right chev"></i></a><?php endforeach ?>
  <div class="two-col">
    <section><div class="section-head"><h2>Tiket terdekat</h2><a href="<?= site_url('customer/tickets') ?>">Semua tiket</a></div>
      <?php if ($next): ?><?= partial('pass_mini', ['t' => $next]) ?><?php else: ?><div class="card-ios empty"><i class="bi bi-ticket-perforated"></i><h3>Belum ada tiket</h3><span>Tiket yang sudah dibayar muncul di sini.</span><a class="btn-ios btn-sm" href="<?= site_url('events') ?>">Cari acara</a></div><?php endif ?></section>
    <section><div class="section-head"><h2>Ringkasan</h2></div><div class="group">
      <a class="li" href="<?= site_url('customer/tickets') ?>"><span class="ico ico-green"><i class="bi bi-ticket-perforated-fill"></i></span><span class="t">Tiket aktif</span><span class="val"><?= $counts['tickets'] ?> <i class="bi bi-chevron-right chev"></i></span></a>
      <a class="li" href="<?= site_url('customer/bookings') ?>"><span class="ico ico-indigo"><i class="bi bi-bag-fill"></i></span><span class="t">Semua pesanan</span><span class="val"><?= $counts['bookings'] ?> <i class="bi bi-chevron-right chev"></i></span></a>
      <a class="li" href="<?= site_url('customer/tickets?tab=past') ?>"><span class="ico ico-blue"><i class="bi bi-person-check-fill"></i></span><span class="t">Acara dihadiri</span><span class="val"><?= $counts['attended'] ?> <i class="bi bi-chevron-right chev"></i></span></a>
      <a class="li" href="<?= site_url('profile') ?>"><span class="ico ico-gray"><i class="bi bi-gear-fill"></i></span><span class="t">Profil & tampilan</span><span class="val"><i class="bi bi-chevron-right chev"></i></span></a>
    </div></section>
  </div>
  <section><div class="section-head"><h2>Segera berlangsung</h2><a href="<?= site_url('events') ?>">Jelajah</a></div><div class="ev-grid"><?php foreach ($suggest as $e): ?><?= partial('event_card', ['e' => $e]) ?><?php endforeach ?></div></section>
</div>
<?= $this->endSection() ?>
