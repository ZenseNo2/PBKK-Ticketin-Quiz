<?php use App\Services\BookingService; ?>
<?php $this->setVar('back', site_url('events')); ?>
<?= $this->extend('layouts/customer') ?><?= $this->section('content') ?>
<?php $canBuy = ! $user || $user['role_name'] === 'customer'; $over = strtotime($event['event_date'] . ' ' . $event['end_time']) < time(); ?>
<?php if ($event['status'] !== 'published'): ?><div class="notice warn mb-3"><i class="bi bi-eye-fill"></i><span>Pratinjau. Acara ini belum terbit untuk publik.</span></div><?php endif ?>
<div class="two-col" style="padding-top:10px">
  <div class="stack-lg">
    <div class="detail-poster"><img class="blur" src="<?= poster_url($event['poster']) ?>" alt=""><img class="full" src="<?= poster_url($event['poster']) ?>" alt="Poster <?= esc($event['event_name'], 'attr') ?>"></div>
    <header class="large-title" style="padding:0"><div><span class="pill pill-blue" style="margin-bottom:9px"><i class="bi bi-<?= esc($event['category_icon'], 'attr') ?>"></i><?= esc($event['category_name']) ?></span><h1><?= esc($event['event_name']) ?></h1><p>Oleh <?= esc($event['organizer_name']) ?></p></div></header>
    <div class="group">
      <div class="li"><span class="ico ico-red"><i class="bi bi-calendar-event-fill"></i></span><span><span class="t d-block"><?= tgl($event['event_date'], 'full') ?></span><span class="s"><?= jam($event['start_time']) ?> – <?= jam($event['end_time']) ?> WIB</span></span></div>
      <div class="li"><span class="ico ico-blue"><i class="bi bi-geo-alt-fill"></i></span><span class="grow"><span class="t d-block"><?= esc($event['venue']) ?></span><span class="s"><?= esc($event['address']) ?></span></span><a href="https://www.google.com/maps/search/?api=1&query=<?= rawurlencode($event['venue'] . ' ' . $event['address']) ?>" target="_blank" rel="noopener">Peta</a></div>
    </div>
    <section><div class="section-head"><h2>Tentang acara</h2></div><p class="prose"><?= esc($event['description'] ?: 'Deskripsi belum tersedia.') ?></p></section>
  </div>
  <form class="sticky stack" id="buy" method="get" action="<?= site_url('customer/checkout/' . $event['slug']) ?>">
    <div><p class="group-title">Pilih tiket</p><div class="group">
      <?php foreach ($tickets as $t): $state = BookingService::saleState($t); $left = BookingService::available($t); $pct = $t['quota'] ? min(100, round(($t['quota'] - $left) / $t['quota'] * 100)) : 0; ?>
        <div class="tk <?= $state === 'on_sale' && ! $over ? '' : 'off' ?>">
          <div><div class="t fw-semibold"><?= esc($t['ticket_name']) ?></div><div class="price"><?= harga($t['price']) ?></div></div>
          <?php if ($state === 'on_sale' && ! $over && $canBuy): ?><div class="stepper" data-price="<?= (float) $t['price'] ?>" data-max="<?= min($left, $t['max_per_order']) ?>"><button type="button" data-d="-1" data-keep aria-label="Kurangi <?= esc($t['ticket_name'], 'attr') ?>" disabled>−</button><output>0</output><button type="button" data-d="1" aria-label="Tambah <?= esc($t['ticket_name'], 'attr') ?>">+</button><input type="hidden" name="qty[<?= $t['id'] ?>]" value="0"></div>
          <?php elseif (! $canBuy && $state === 'on_sale'): ?><span></span>
          <?php else: ?><span class="pill pill-<?= $state === 'sold_out' ? 'red' : 'gray' ?>"><?= ['sold_out' => 'Habis', 'upcoming' => 'Mulai ' . tgl($t['sale_start'], 'day'), 'ended' => 'Ditutup'][$state] ?? 'Ditutup' ?></span><?php endif ?>
          <div style="grid-column:1/-1;margin-top:8px"><div class="meter <?= $pct >= 85 ? 'warn' : '' ?>"><i style="width:<?= $pct ?>%"></i></div><div class="s muted small mt-1">Sisa <?= $left ?> dari <?= $t['quota'] ?> · maks. <?= $t['max_per_order'] ?> per pesanan</div></div>
        </div>
      <?php endforeach ?>
      <?php if (! $tickets): ?><div class="empty"><i class="bi bi-ticket-perforated"></i><span>Tiket belum dijual.</span></div><?php endif ?>
    </div></div>
    <?php if ($canBuy): ?><div class="card-ios stack only-buy"><div class="sum" style="padding:0"><span class="muted" data-count>Belum ada tiket dipilih</span><b data-total>Rp0</b></div><button class="btn-ios btn-full" data-buy data-keep disabled><?= $user ? 'Pesan tiket' : 'Masuk untuk memesan' ?></button></div>
    <?php else: ?><div class="notice"><i class="bi bi-info-circle-fill"></i><span>Pemesanan hanya untuk akun customer.</span></div><?php endif ?>
  </form>
</div>
<?= $this->endSection() ?>
<?= $this->section('buybar') ?><?php if ((! $user || $user['role_name'] === 'customer') && $tickets): ?><div class="buybar"><div class="grow"><b data-total style="font-size:1.15rem">Rp0</b><div class="muted small" data-count>Belum ada tiket dipilih</div></div><button class="btn-ios" form="buy" data-buy data-keep disabled>Pesan</button></div><?php endif ?><?= $this->endSection() ?>
<?= $this->section('scripts') ?><script>
(() => { const rp = n => n ? 'Rp' + n.toLocaleString('id-ID') : 'Gratis', st = [...document.querySelectorAll('.stepper')];
  const up = () => { let n = 0, t = 0; st.forEach(s => { const q = +s.querySelector('input').value; n += q; t += q * s.dataset.price; s.querySelector('output').textContent = q; s.querySelector('[data-d="-1"]').disabled = q < 1; s.querySelector('[data-d="1"]').disabled = q >= +s.dataset.max; });
    document.querySelectorAll('[data-total]').forEach(e => e.textContent = n ? rp(t) : 'Rp0'); document.querySelectorAll('[data-count]').forEach(e => e.textContent = n ? n + ' tiket dipilih' : 'Belum ada tiket dipilih'); document.querySelectorAll('[data-buy]').forEach(b => b.disabled = !n); };
  st.forEach(s => s.addEventListener('click', e => { const d = e.target.dataset.d; if (d) { const i = s.querySelector('input'); i.value = Math.max(0, Math.min(+s.dataset.max, +i.value + +d)); up(); } })); addEventListener('pageshow', up); up(); })();
</script><?= $this->endSection() ?>
