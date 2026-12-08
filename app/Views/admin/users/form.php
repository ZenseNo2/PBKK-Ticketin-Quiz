<?php $this->setVar('back', site_url('admin/users')); $this->setVar('pageClass', 'page-narrow'); $v = static fn ($k, $d = '') => $account[$k] ?? $d; $opts = []; foreach ($roles as $r) { $opts[$r['id']] = role_label($r['role_name']); } ?>
<?= $this->extend('layouts/admin') ?><?= $this->section('content') ?>
<header class="large-title"><h1><?= esc($title) ?></h1></header>
<form method="post" action="<?= site_url('admin/users' . ($account ? '/' . $account['id'] : '')) ?>" class="stack-lg"><?= csrf_field() ?><?php if ($account): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>
  <div class="group"><?= field('name', 'Nama', $v('name'), 'text', ['attrs' => 'required']) ?><?= field('email', 'Email', $v('email'), 'email', ['attrs' => 'required']) ?><?= field('phone', 'Nomor HP', $v('phone'), 'tel', ['placeholder' => 'Opsional']) ?></div>
  <div><div class="group"><?= field('role_id', 'Peran', $v('role_id', 4), 'select', ['options' => $opts]) ?><?= field('password', 'Kata sandi', '', 'password', ['attrs' => 'autocomplete="new-password"' . ($account ? '' : ' required'), 'placeholder' => $account ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter']) ?><label class="li"><span class="t">Akun aktif</span><input class="switch" type="checkbox" name="status" value="1" <?= $v('status', 'active') === 'active' ? 'checked' : '' ?>></label></div><p class="group-note">Akun nonaktif tidak bisa masuk.</p></div>
  <button class="btn-ios btn-full">Simpan</button>
</form>
<?= $this->endSection() ?>
