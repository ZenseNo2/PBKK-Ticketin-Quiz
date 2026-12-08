<?php $this->setVar('back', site_url('events/' . $event['slug'])); ?>
<?= $this->extend('layouts/customer') ?><?= $this->section('content') ?>
<?php $e1 = session('errors') ?? []; $first = true; ?>
<header class="large-title"><div><h1>Checkout</h1><p><?= esc($event['event_name']) ?> · <?= tgl($event['event_date'], 'long') ?></p></div></header>
<form method="post" action="<?= site_url('customer/bookings') ?>" class="two-col"><?= csrf_field() ?><input type="hidden" name="event_id" value="<?= $event['id'] ?>">
  <div class="stack-lg">
    <?php if ($e1): ?><div class="notice bad"><i class="bi bi-exclamation-circle-fill"></i><span><?= esc(reset($e1)) ?></span></div><?php endif ?>
    <div><p class="group-title">Data pemesan</p><div class="group">
      <?= field('buyer_name', 'Nama', $user['name'], 'text', ['attrs' => 'required']) ?><?= field('buyer_email', 'Email', $user['email'], 'email', ['attrs' => 'required']) ?><?= field('buyer_phone', 'Nomor HP', $user['phone'], 'tel', ['attrs' => 'required']) ?>
    </div><p class="group-note">E-ticket dikirim ke email ini.</p></div>
    <?php foreach ($lines as $l): for ($i = 0; $i < $l['qty']; $i++): $old = old('attendees', [], false)[$l['id']][$i] ?? null; ?>
      <div><p class="group-title">Peserta <?= $i + 1 ?> · <?= esc($l['ticket_name']) ?></p><div class="group">
        <div class="field"><label for="a<?= $l['id'] . $i ?>n">Nama</label><input id="a<?= $l['id'] . $i ?>n" name="attendees[<?= $l['id'] ?>][<?= $i ?>][name]" value="<?= esc($old['name'] ?? ($first ? $user['name'] : ''), 'attr') ?>" required minlength="3" maxlength="120" placeholder="Sesuai identitas"></div>
        <div class="field"><label for="a<?= $l['id'] . $i ?>e">Email</label><input id="a<?= $l['id'] . $i ?>e" type="email" name="attendees[<?= $l['id'] ?>][<?= $i ?>][email]" value="<?= esc($old['email'] ?? ($first ? $user['email'] : ''), 'attr') ?>" placeholder="Opsional"></div>
      </div></div>
    <?php $first = false; endfor; endforeach ?>
  </div>
  <div class="sticky stack"><div class="card-ios"><div class="flex" style="margin-bottom:14px"><img class="thumb" src="<?= poster_url($event['poster']) ?>" alt=""><div class="grow"><b class="clip d-block"><?= esc($event['event_name']) ?></b><span class="muted small"><?= esc($event['venue']) ?></span></div></div>
    <?php foreach ($lines as $l): ?><div class="sum"><span><?= esc($l['ticket_name']) ?> × <?= $l['qty'] ?></span><span class="num"><?= harga($l['price'] * $l['qty']) ?></span></div><?php endforeach ?>
    <div class="sum muted"><span>Subtotal</span><span class="num"><?= rupiah($totals['subtotal']) ?></span></div><div class="sum muted"><span>Biaya admin</span><span class="num"><?= rupiah($totals['admin_fee']) ?></span></div><div class="sum muted"><span>Diskon</span><span class="num"><?= rupiah($totals['discount']) ?></span></div>
    <div class="sum total"><span>Total</span><span class="num"><?= harga($totals['total_amount']) ?></span></div></div>
    <button class="btn-ios btn-full">Buat pesanan</button><p class="group-note">Setelah ini tiketmu kami simpan selama <?= esc(setting('booking_expiry_minutes')) ?> menit untuk dibayar.</p></div>
</form>
<?= $this->endSection() ?>
