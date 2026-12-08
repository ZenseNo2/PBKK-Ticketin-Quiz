<?= $this->extend('layouts/customer') ?><?= $this->section('content') ?>
<?php $url = static fn (array $x) => site_url('events') . '?' . http_build_query(array_filter(array_merge($f, $x))); ?>
<header class="large-title"><h1>Acara</h1></header>
<div class="stack" style="margin-bottom:22px">
  <form class="search" role="search"><i class="bi bi-search"></i><input name="q" type="search" value="<?= esc($f['q'], 'attr') ?>" placeholder="Cari acara atau lokasi" aria-label="Cari acara">
    <?php foreach (['category', 'when', 'sort'] as $k): if ($f[$k]): ?><input type="hidden" name="<?= $k ?>" value="<?= esc((string) $f[$k], 'attr') ?>"><?php endif; endforeach ?></form>
  <div class="chip-row"><a class="chip <?= $f['category'] ? '' : 'active' ?>" href="<?= esc($url(['category' => null]), 'attr') ?>">Semua</a>
    <?php foreach ($categories as $c): ?><a class="chip <?= $f['category'] === (int) $c['id'] ? 'active' : '' ?>" href="<?= esc($url(['category' => $c['id']]), 'attr') ?>"><i class="bi bi-<?= esc($c['icon'], 'attr') ?>"></i><?= esc($c['category_name']) ?></a><?php endforeach ?></div>
  <div class="flex wrap between">
    <div class="seg"><?php foreach (['' => 'Kapan saja', 'week' => '7 hari', 'month' => '30 hari'] as $k => $l): ?><a class="<?= $f['when'] === $k ? 'active' : '' ?>" href="<?= esc($url(['when' => $k]), 'attr') ?>"><?= $l ?></a><?php endforeach ?></div>
    <div class="seg"><?php foreach (['' => 'Terdekat', 'popular' => 'Populer', 'price' => 'Termurah'] as $k => $l): ?><a class="<?= $f['sort'] === $k ? 'active' : '' ?>" href="<?= esc($url(['sort' => $k]), 'attr') ?>"><?= $l ?></a><?php endforeach ?></div>
  </div>
</div>
<?php if ($events): ?><div class="ev-grid"><?php foreach ($events as $e): ?><?= partial('event_card', ['e' => $e]) ?><?php endforeach ?></div><?php if ($pager->getPageCount() > 1): ?><div class="mt-4"><?= $pager->links() ?></div><?php endif ?>
<?php else: ?><div class="card-ios empty"><i class="bi bi-calendar-x"></i><h3>Tidak ada acara yang cocok</h3><span>Coba kata kunci lain atau hapus filter.</span><a class="btn-ios btn-tinted btn-sm" href="<?= site_url('events') ?>">Hapus filter</a></div><?php endif ?>
<?= $this->endSection() ?>
