<?php $this->setVar('pageClass', 'page-narrow'); ?>
<?= $this->extend('layouts/admin') ?><?= $this->section('content') ?>
<header class="large-title"><h1>Kategori acara</h1><a class="btn-ios" href="<?= site_url('admin/categories/new') ?>"><i class="bi bi-plus-lg"></i>Kategori</a></header>
<div class="group"><?php foreach ($categories as $c): ?><a class="li" href="<?= site_url('admin/categories/' . $c['id'] . '/edit') ?>"><span class="ico ico-<?= esc($c['color'], 'attr') ?>"><i class="bi bi-<?= esc($c['icon'], 'attr') ?>"></i></span><span class="grow"><span class="t d-block"><?= esc($c['category_name']) ?></span><span class="s"><?= esc($c['description']) ?></span></span><span class="val"><?= $c['total'] ?> acara</span><i class="bi bi-chevron-right chev"></i></a><?php endforeach ?></div>
<?= $this->endSection() ?>
