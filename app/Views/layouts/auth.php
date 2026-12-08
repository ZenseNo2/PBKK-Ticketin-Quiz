<?= $this->include('partials/head') ?>
<?php $posters = array_column(model('EventModel')->select('poster')->where('status', 'published')->where('poster IS NOT NULL')->orderBy('event_date', 'DESC')->findAll(3), 'poster'); ?>
<body>
<div class="auth">
  <aside class="auth-art" aria-hidden="true">
    <span class="brand"><?= $this->include('partials/brand') ?></span>
    <div class="fan"><?php foreach ($posters as $p): ?><img src="<?= poster_url($p) ?>" alt=""><?php endforeach ?></div>
    <h2>Acara favoritmu, satu ketukan lagi.</h2>
  </aside>
  <main class="auth-form">
    <div class="auth-box">
      <div class="flex between"><a class="brand" href="<?= site_url() ?>"><?= $this->include('partials/brand') ?></a><?= $this->include('partials/theme_menu') ?></div>
      <?= $this->renderSection('content') ?>
    </div>
  </main>
</div>
<?= $this->include('partials/scripts') ?>
</body></html>
