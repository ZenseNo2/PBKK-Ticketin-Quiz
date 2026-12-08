<?php use App\Controllers\CategoryController as CC; $this->setVar('back', site_url('admin/categories')); $this->setVar('pageClass', 'page-narrow'); $ic = old('icon', $category['icon'] ?? CC::ICONS[0]); $cl = old('color', $category['color'] ?? CC::COLORS[0]); ?>
<?= $this->extend('layouts/admin') ?><?= $this->section('content') ?>
<header class="large-title"><h1><?= esc($title) ?></h1></header>
<form method="post" action="<?= site_url('admin/categories' . ($category ? '/' . $category['id'] : '')) ?>" class="stack-lg"><?= csrf_field() ?><?php if ($category): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>
  <div class="group"><?= field('category_name', 'Nama', $category['category_name'] ?? '', 'text', ['attrs' => 'required']) ?><?= field('description', 'Deskripsi', $category['description'] ?? '', 'text', ['placeholder' => 'Opsional']) ?></div>
  <div><p class="group-title">Ikon</p><div class="group"><div class="swatches"><?php foreach (CC::ICONS as $i): ?><label title="<?= $i ?>"><input type="radio" name="icon" value="<?= $i ?>" <?= $ic === $i ? 'checked' : '' ?>><span class="ico ico-gray"><i class="bi bi-<?= $i ?>"></i></span></label><?php endforeach ?></div></div></div>
  <div><p class="group-title">Warna</p><div class="group"><div class="swatches"><?php foreach (CC::COLORS as $c): ?><label title="<?= $c ?>"><input type="radio" name="color" value="<?= $c ?>" <?= $cl === $c ? 'checked' : '' ?>><span class="ico ico-<?= $c ?>"></span></label><?php endforeach ?></div></div></div>
  <button class="btn-ios btn-full">Simpan</button>
</form>
<?php if ($category): ?><form method="post" class="mt-3" action="<?= site_url('admin/categories/' . $category['id']) ?>" data-confirm="Hapus kategori?|Kategori yang masih dipakai acara tidak bisa dihapus.|Hapus|danger"><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn-ios btn-red btn-full">Hapus kategori</button></form><?php endif ?>
<?= $this->endSection() ?>
