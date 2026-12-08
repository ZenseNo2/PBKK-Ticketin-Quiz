<?= $this->extend('layouts/auth') ?><?= $this->section('content') ?>
<div><h1>Lupa kata sandi</h1><p class="muted mb-0">Kami kirim tautan untuk membuat kata sandi baru.</p></div>
<?php if (session('sent')): ?>
  <div class="notice ok"><i class="bi bi-envelope-check-fill"></i><span>Kalau email itu terdaftar, tautannya sudah dikirim dan berlaku 1 jam.</span></div>
<?php endif ?>
<form method="post" action="<?= site_url('auth/forgot') ?>" class="stack"><?= csrf_field() ?>
  <div class="group"><?= field('email', 'Email', '', 'email', ['attrs' => 'required', 'placeholder' => 'nama@email.com']) ?></div>
  <button class="btn-ios btn-full">Kirim tautan</button>
  <a class="text-center" href="<?= site_url('login') ?>">Kembali ke halaman masuk</a>
</form>
<?= $this->endSection() ?>
