<?php $this->setVar('back', site_url('customer/tickets')); ?>
<?= $this->extend('layouts/customer') ?><?= $this->section('content') ?>
<div style="max-width:420px;margin:16px auto 0" class="stack">
  <article class="pass pass-<?= esc($t['category_color'], 'attr') ?> <?= $t['status'] !== 'Valid' ? 'used' : '' ?>">
    <div class="pass-top"><span class="clip"><?= esc($t['category_name']) ?></span><span class="r"><small>Tanggal</small><?= tgl($t['event_date'], 'day') ?></span></div>
    <img class="pass-hero" src="<?= poster_url($t['poster']) ?>" alt="">
    <div class="pass-body"><h3><?= esc($t['event_name']) ?></h3><dl class="pass-grid mb-0">
      <div><dt>Peserta</dt><dd><?= esc($t['attendee_name']) ?></dd></div><div><dt>Tiket</dt><dd><?= esc($t['ticket_name']) ?></dd></div>
      <div><dt>Waktu</dt><dd><?= tgl($t['event_date'], 'short') ?><br><?= jam($t['start_time']) ?> – <?= jam($t['end_time']) ?></dd></div><div><dt>Lokasi</dt><dd><?= esc($t['venue']) ?></dd></div>
      <div><dt>Nomor booking</dt><dd><?= esc($t['booking_code']) ?></dd></div><div><dt>Status</dt><dd><?= esc(status_label($t['status'])[0]) ?></dd></div></dl></div>
    <div class="pass-cut"><i></i></div>
    <div class="pass-qr"><div class="q"><img src="<?= $qr ?>" alt="QR tiket <?= esc($t['ticket_code'], 'attr') ?>"><?php if ($t['status'] === 'Used'): ?><div class="stamp">Sudah dipakai<br><?= tgl($t['checkin_time'], 'short', true) ?></div><?php elseif ($t['status'] === 'Cancelled'): ?><div class="stamp">Dibatalkan</div><?php endif ?></div><code><?= esc($t['ticket_code']) ?></code></div>
  </article>
  <a class="btn-ios btn-full" href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>"><i class="bi bi-file-earmark-arrow-down"></i>Unduh PDF</a>
  <a class="btn-ios btn-gray btn-full" href="<?= site_url('customer/bookings/' . $t['booking_code']) ?>">Lihat pesanan</a>
  <p class="group-note text-center">Tunjukkan QR ini ke petugas. Satu tiket untuk satu orang, satu kali masuk.</p>
</div>
<?= $this->endSection() ?>
