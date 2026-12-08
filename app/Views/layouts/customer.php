<?php $u = current_user(); $isCust = $u && $u['role_name'] === 'customer'; ?>
<?= $this->include('partials/head') ?>
<body class="has-tabs">
<header class="navbar-ios"><div class="navbar-in">
  <?php if (! empty($back)): ?><a class="back only-m" href="<?= esc($back, 'attr') ?>"><i class="bi bi-chevron-left"></i>Kembali</a><?php endif ?>
  <a class="brand <?= ! empty($back) ? 'only-d' : '' ?>" href="<?= site_url() ?>"><?= $this->include('partials/brand') ?></a>
  <span class="nav-title only-m clip"><?= esc($title ?? '') ?></span>
  <nav class="nav-links" aria-label="Utama">
    <a href="<?= site_url() ?>" class="<?= uri_string() === '' || uri_string() === '/' ? 'active' : '' ?>">Beranda</a>
    <a href="<?= site_url('events') ?>" class="<?= is_active('events') ?>">Acara</a>
    <?php if ($isCust): ?>
      <a href="<?= site_url('customer/tickets') ?>" class="<?= is_active('customer/tickets') ?>">Tiket saya</a>
      <a href="<?= site_url('customer/bookings') ?>" class="<?= is_active('customer/bookings', 'customer/payments') ?>">Pesanan</a>
    <?php endif ?>
  </nav>
  <span class="grow only-m"></span>
  <div class="flex" style="margin-left:auto">
    <?= $this->include('partials/theme_menu') ?>
    <?php if ($isCust): ?><a class="avatar" href="<?= site_url('customer/dashboard') ?>" aria-label="Akun saya"><?= esc(initials($u['name'])) ?></a>
    <?php elseif ($u): ?><a class="btn-ios btn-sm" href="<?= site_url('dashboard') ?>">Portal</a>
    <?php else: ?><a class="btn-ios btn-sm" href="<?= site_url('login') ?>">Masuk</a><?php endif ?>
  </div>
</div></header>
<main class="page <?= $pageClass ?? '' ?>"><?= $this->renderSection('content') ?></main>
<footer class="foot">© <?= date('Y') ?> <?= esc(setting('app_name')) ?> · Bantuan: <?= esc(setting('support_email')) ?></footer>
<?= $this->renderSection('buybar') ?>
<nav class="tabbar" aria-label="Menu bawah">
  <a href="<?= site_url() ?>" class="<?= uri_string() === '' || uri_string() === '/' ? 'active' : '' ?>"><i class="bi bi-house-door-fill"></i>Beranda</a>
  <a href="<?= site_url('events') ?>" class="<?= is_active('events') ?>"><i class="bi bi-search"></i>Acara</a>
  <?php if ($isCust): ?>
    <a href="<?= site_url('customer/tickets') ?>" class="<?= is_active('customer/tickets') ?>"><i class="bi bi-ticket-perforated-fill"></i>Tiket</a>
    <a href="<?= site_url('customer/bookings') ?>" class="<?= is_active('customer/bookings', 'customer/payments') ?>"><i class="bi bi-bag-fill"></i>Pesanan</a>
    <a href="<?= site_url('profile') ?>" class="<?= is_active('profile') ?>"><i class="bi bi-person-circle"></i>Profil</a>
  <?php else: ?>
    <a href="<?= site_url($u ? 'dashboard' : 'login') ?>"><i class="bi bi-person-circle"></i><?= $u ? 'Portal' : 'Masuk' ?></a>
  <?php endif ?>
</nav>
<?= $this->include('partials/scripts') ?>
</body></html>
