<?php $this->setVar('datatable', true); ?>
<?= $this->extend('layouts/admin') ?><?= $this->section('content') ?>
<header class="large-title"><div><h1>Log aktivitas</h1><p>Jejak aksi penting untuk audit. 500 terbaru.</p></div></header>
<div class="table-card"><table class="table-ios" data-dt><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Keterangan</th><th>IP</th></tr></thead><tbody><?php foreach ($logs as $l): ?><tr><td class="text-nowrap" data-order="<?= $l['id'] ?>"><?= tgl($l['created_at'], 'short', true) ?></td><td><?= esc($l['name'] ?? 'Sistem') ?></td><td><span class="pill"><?= esc($l['activity']) ?></span></td><td><?= esc($l['description']) ?></td><td class="num"><?= esc($l['ip_address']) ?></td></tr><?php endforeach ?></tbody></table></div>
<?= $this->endSection() ?>
