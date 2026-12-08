<?= $this->extend('layouts/customer') ?><?= $this->section('content') ?>
<?php $cover = $popular[0] ?? $latest[0] ?? null; ?>
<div class="stack-lg">
  <section class="hero">
    <?php if ($cover): ?><img class="bg" src="<?= poster_url($cover['poster']) ?>" alt=""><?php endif ?>
    <div class="hero-in"><h1>Temukan acara, amankan tiketmu</h1><p>Konser, workshop, festival, sampai lari pagi. Pesan, bayar, lalu masuk cukup dengan QR di ponsel.</p>
      <form class="search" action="<?= site_url('events') ?>" role="search"><i class="bi bi-search"></i><input name="q" type="search" placeholder="Cari acara atau lokasi" aria-label="Cari acara"><button class="btn-ios btn-sm">Cari</button></form>
      <?php if ($cover): ?><a class="flex" style="color:#fff;font-weight:600" href="<?= site_url('events/' . $cover['slug']) ?>"><span class="clip">Paling ramai: <?= esc($cover['event_name']) ?></span><i class="bi bi-arrow-right"></i></a><?php endif ?>
    </div>
  </section>
  <section><div class="section-head"><h2>Kategori</h2></div><div class="cat-grid">
    <?php foreach ($categories as $c): ?><a class="cat" href="<?= site_url('events?category=' . $c['id']) ?>"><span class="ico ico-lg ico-<?= esc($c['color'], 'attr') ?>"><i class="bi bi-<?= esc($c['icon'], 'attr') ?>"></i></span><?= esc($c['category_name']) ?></a><?php endforeach ?>
  </div></section>
  <section><div class="section-head"><h2>Populer</h2><a href="<?= site_url('events?sort=popular') ?>">Lihat semua</a></div><div class="ev-scroll"><?php foreach ($popular as $e): ?><?= partial('event_card', ['e' => $e]) ?><?php endforeach ?></div></section>
  <section><div class="section-head"><h2>Terbaru</h2><a href="<?= site_url('events') ?>">Lihat semua</a></div><div class="ev-grid"><?php foreach ($latest as $e): ?><?= partial('event_card', ['e' => $e]) ?><?php endforeach ?></div></section>
</div>
<?= $this->endSection() ?>
