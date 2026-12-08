<?php $this->setVar('back', site_url('customer/bookings/' . $b['booking_code'])); ?>
<?= $this->extend('layouts/customer') ?><?= $this->section('content') ?>
<?php $pend = $p['payment_status'] === 'Pending' && $b['status'] === 'Pending'; $manual = $p['payment_method'] === 'manual_transfer'; $err = session('errors')['proof'] ?? null; ?>
<div style="max-width:520px;margin:0 auto" class="stack">
  <header class="large-title"><h1>Pembayaran</h1><?= badge($p['payment_status']) ?></header>
  <div class="card-ios paybox">
    <?php if ($p['payment_status'] === 'Paid'): ?><span class="big-check"><i class="bi bi-check-lg"></i></span><div><div class="amount"><?= rupiah($p['amount']) ?></div><span class="muted">Lunas <?= tgl($p['paid_at'], 'short', true) ?></span></div><a class="btn-ios btn-full" href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>">Lihat e-ticket</a>
    <?php elseif ($pend): ?>
      <div><span class="muted">Total tagihan</span><div class="amount"><?= rupiah($p['amount']) ?></div></div>
      <?php if (! $p['proof_file']): ?><span class="pill pill-orange" style="font-size:.95rem;padding:6px 14px"><i class="bi bi-clock-fill"></i><span class="timer" data-countdown="<?= strtotime($b['expired_at']) - time() ?>"></span></span><?php endif ?>
      <?php if ($qr): ?><div class="qrbox"><img src="<?= $qr ?>" alt="Kode QRIS"></div><span class="muted small">Pindai dengan aplikasi bank atau e-wallet</span>
      <?php else: ?><div class="stack" style="width:100%"><span class="muted"><?= esc($method['label']) ?></span><div class="paycode"><?= esc($p['pay_code']) ?></div><button class="btn-ios btn-tinted btn-sm" style="justify-self:center" data-copy="<?= esc($p['pay_code'], 'attr') ?>"><i class="bi bi-copy"></i>Salin</button></div><?php endif ?>
    <?php else: ?><span class="big-check" style="background:var(--gray)"><i class="bi bi-x-lg"></i></span><div><b class="d-block" style="font-size:1.2rem"><?= status_label($p['payment_status'])[0] ?></b><span class="muted"><?= esc($p['note'] ?? '') ?></span></div><a class="btn-ios btn-full" href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>"><?= $b['status'] === 'Pending' ? 'Coba metode lain' : 'Lihat pesanan' ?></a><?php endif ?>
  </div>
  <div class="group"><div class="li"><span class="t">Acara</span><span class="val clip"><?= esc($b['event_name']) ?></span></div><div class="li"><span class="t">Metode</span><span class="val"><?= esc($method['label']) ?></span></div><div class="li"><span class="t">Referensi</span><span class="val num"><?= esc($p['payment_reference']) ?></span></div><div class="li"><span class="t">Nomor booking</span><span class="val num"><?= esc($b['booking_code']) ?></span></div></div>
  <?php if ($pend && $manual && $p['proof_file']): ?><div class="notice"><i class="bi bi-hourglass-split"></i><span>Bukti sudah kami terima dan sedang diperiksa.</span></div>
  <?php elseif ($pend && $manual): ?><form method="post" enctype="multipart/form-data" action="<?= site_url('customer/payments/' . $p['payment_reference'] . '/proof') ?>" class="stack"><?= csrf_field() ?><div><p class="group-title">Bukti transfer</p><div class="group"><div class="field"><input type="file" name="proof" accept="image/jpeg,image/png,image/webp" required aria-label="Bukti transfer"><?php if ($err): ?><div class="err"><?= esc($err) ?></div><?php endif ?></div></div><p class="group-note">JPG, PNG, atau WebP, maksimal 3 MB.</p></div><button class="btn-ios btn-full">Kirim bukti</button></form>
  <?php elseif ($pend && $sandbox): ?><div><p class="group-title">Mode uji coba</p><div class="card-ios stack"><span class="muted small">Belum ada uang sungguhan. Tombol ini meniru kabar dari gateway pembayaran.</span><div class="flex"><button class="btn-ios btn-green grow" data-sim="success">Bayar berhasil</button><button class="btn-ios btn-red grow" data-sim="fail">Bayar gagal</button></div></div></div><?php endif ?>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><?php if ($pend): ?><script>
const base = <?= json_encode(site_url('customer/payments/' . $p['payment_reference'])) ?>, hook = <?= json_encode(site_url('webhooks/payment')) ?>;
document.querySelectorAll('[data-sim]').forEach(b => b.onclick = async () => {
  document.querySelectorAll('[data-sim]').forEach(x => x.disabled = true);
  const r = await postForm(base + '/simulate', { outcome: b.dataset.sim }); if (!r.ok) return location.reload();
  const { body, signature } = await r.json();
  await fetch(hook, { method: 'POST', body, headers: { 'Content-Type': 'application/json', 'X-Signature': signature } }); location.reload();
});
setInterval(async () => { const r = await fetch(base + '/status', { headers: { 'X-Requested-With': 'XMLHttpRequest' } }); if (r.ok && (await r.json()).payment !== 'Pending') location.reload(); }, 6000);
</script><?php endif ?><?= $this->endSection() ?>
