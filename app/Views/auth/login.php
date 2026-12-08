<?= $this->extend('layouts/auth') ?><?= $this->section('content') ?>
<div><h1>Masuk</h1><p class="muted mb-0">Pakai email dan kata sandi akunmu.</p></div>
<form method="post" action="<?= site_url('auth/login') ?>" class="stack"><?= csrf_field() ?>
  <div class="group">
    <?= field('email', 'Email', '', 'email', ['attrs' => 'required autocomplete="email" autofocus', 'placeholder' => 'nama@email.com']) ?>
    <?= field('password', 'Kata sandi', '', 'password', ['attrs' => 'required autocomplete="current-password"', 'placeholder' => 'Wajib diisi']) ?>
  </div>
  <button class="btn-ios btn-full">Masuk</button>
  <div class="flex between wrap"><a href="<?= site_url('forgot-password') ?>">Lupa kata sandi?</a><a href="<?= site_url('register') ?>">Buat akun baru</a></div>
</form>
<?= $this->endSection() ?>
