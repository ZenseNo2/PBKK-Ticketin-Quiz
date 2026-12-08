<?php $u = current_user(); $nav = include APPPATH . 'Views/partials/nav_items.php'; $isOfficer = $u['role_name'] === 'officer'; ?>
<?= $this->include('partials/head') ?>
<body class="has-tabs">
<div class="shell">
  <aside class="side" aria-label="Menu">
    <a class="brand" href="<?= site_url('dashboard') ?>"><?= $this->include('partials/brand') ?></a>
    <?php foreach ($nav as $label => $items): ?>
      <div class="side-label"><?= esc($label) ?></div>
      <?php foreach ($items as [$href, $text, $icon, $color, $count]): ?>
        <a class="item <?= is_active($href) ?>" href="<?= site_url($href) ?>"><span class="ico ico-<?= $color ?>"><i class="bi bi-<?= $icon ?>"></i></span><?= esc($text) ?><?php if ($count): ?><span class="count"><?= $count ?></span><?php endif ?></a>
      <?php endforeach ?>
    <?php endforeach ?>
    <div class="side-user">
      <a class="flex grow" href="<?= site_url('profile') ?>" style="color:inherit"><span class="avatar"><?= esc(initials($u['name'])) ?></span><span class="grow"><b class="clip d-block" style="font-size:.92rem"><?= esc($u['name']) ?></b><span class="muted" style="font-size:.78rem"><?= role_label($u['role_name']) ?></span></span></a>
      <form method="post" action="<?= site_url('logout') ?>" data-confirm="Keluar?|Anda perlu masuk lagi untuk membuka portal.|Keluar|danger"><?= csrf_field() ?><button class="round-btn" aria-label="Keluar"><i class="bi bi-box-arrow-right"></i></button></form>
    </div>
  </aside>
  <div class="main">
    <header class="navbar-ios"><div class="navbar-in">
      <?php if (! empty($back)): ?><a class="back" href="<?= esc($back, 'attr') ?>"><i class="bi bi-chevron-left"></i>Kembali</a><?php else: ?><a class="brand only-m" href="<?= site_url('dashboard') ?>"><?= $this->include('partials/brand') ?></a><?php endif ?>
      <span class="nav-title clip"><?= esc($title ?? '') ?></span>
      <div class="flex" style="margin-left:auto"><?= $this->include('partials/theme_menu') ?><a class="round-btn only-d" href="<?= site_url('events') ?>" aria-label="Lihat situs publik" title="Lihat situs publik"><i class="bi bi-globe2"></i></a></div>
    </div></header>
    <main class="page <?= $pageClass ?? '' ?>"><?= $this->renderSection('content') ?></main>
  </div>
</div>
<nav class="tabbar" aria-label="Menu bawah">
  <?php $tabs = $isOfficer
      ? [['officer/dashboard', 'Beranda', 'house-door-fill'], ['officer/scan', 'Pindai', 'qr-code-scan'], ['officer/history', 'Riwayat', 'clock-history'], ['profile', 'Profil', 'person-circle']]
      : [['admin/dashboard', 'Dashboard', 'bar-chart-fill'], ['admin/events', 'Acara', 'calendar-event-fill'], ['admin/bookings', 'Pesanan', 'bag-fill'], ['officer/scan', 'Pindai', 'qr-code-scan']];
  foreach ($tabs as [$h, $t, $i]): ?><a href="<?= site_url($h) ?>" class="<?= is_active($h) ?>"><i class="bi bi-<?= $i ?>"></i><?= $t ?></a><?php endforeach ?>
  <?php if (! $isOfficer): ?><button data-bs-toggle="offcanvas" data-bs-target="#more"><i class="bi bi-grid-fill"></i>Menu</button><?php endif ?>
</nav>
<?php if (! $isOfficer): ?>
<div class="offcanvas offcanvas-bottom sheet" id="more" tabindex="-1" aria-label="Menu lengkap"><div class="grab"></div><div class="offcanvas-body stack">
  <?php foreach ($nav as $label => $items): ?><div><p class="group-title"><?= esc($label) ?></p><div class="group">
    <?php foreach ($items as [$href, $text, $icon, $color, $count]): ?><a class="li" href="<?= site_url($href) ?>"><span class="ico ico-<?= $color ?>"><i class="bi bi-<?= $icon ?>"></i></span><span class="t"><?= esc($text) ?></span><span class="val"><?php if ($count): ?><span class="pill pill-red"><?= $count ?></span><?php endif ?> <i class="bi bi-chevron-right chev"></i></span></a><?php endforeach ?>
  </div></div><?php endforeach ?>
  <div class="group"><a class="li" href="<?= site_url('profile') ?>"><span class="avatar"><?= esc(initials($u['name'])) ?></span><span class="t"><?= esc($u['name']) ?></span><i class="bi bi-chevron-right chev val"></i></a></div>
</div></div>
<?php endif ?>
<?= $this->include('partials/scripts') ?>
</body></html>
