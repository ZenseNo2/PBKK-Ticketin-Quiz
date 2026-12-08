<?= $this->extend('layouts/auth') ?><?= $this->section('content') ?>
<div><h1>Kata sandi baru</h1><p class="muted mb-0">Minimal 8 karakter, gabungan huruf dan angka.</p></div>
<form method="post" action="<?= site_url('auth/reset') ?>" class="stack"><?= csrf_field() ?><input type="hidden" name="token" value="<?= esc($token, 'attr') ?>">
  <div class="group">
    <?= field('password', 'Kata sandi', '', 'password', ['attrs' => 'required autocomplete="new-password"']) ?>
    <?= field('password_confirm', 'Ulangi', '', 'password', ['attrs' => 'required autocomplete="new-password"']) ?>
  </div>
  <button class="btn-ios btn-full">Simpan kata sandi</button>
</form>
<?= $this->endSection() ?>
