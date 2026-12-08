<?= $this->extend('layouts/auth') ?><?= $this->section('content') ?>
<div><h1>Buat akun</h1><p class="muted mb-0">Gratis, dan tiketmu tersimpan di satu tempat.</p></div>
<form method="post" action="<?= site_url('auth/register') ?>" class="stack"><?= csrf_field() ?>
  <div class="group">
    <?= field('name', 'Nama', '', 'text', ['attrs' => 'required autocomplete="name"', 'placeholder' => 'Nama lengkap']) ?>
    <?= field('email', 'Email', '', 'email', ['attrs' => 'required autocomplete="email"', 'placeholder' => 'nama@email.com']) ?>
    <?= field('phone', 'Nomor HP', '', 'tel', ['attrs' => 'required autocomplete="tel"', 'placeholder' => '08xxxxxxxxxx']) ?>
  </div>
  <div><div class="group">
    <?= field('password', 'Kata sandi', '', 'password', ['attrs' => 'required autocomplete="new-password"', 'placeholder' => 'Minimal 8 karakter']) ?>
    <?= field('password_confirm', 'Ulangi', '', 'password', ['attrs' => 'required autocomplete="new-password"', 'placeholder' => 'Ketik sekali lagi']) ?>
  </div><p class="group-note">Gabungkan huruf dan angka.</p></div>
  <button class="btn-ios btn-full">Buat akun</button>
  <p class="text-center muted mb-0">Sudah punya akun? <a href="<?= site_url('login') ?>">Masuk</a></p>
</form>
<?= $this->endSection() ?>
