<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= esc($title ?? 'TIKETIN') ?> · <?= esc(setting('app_name')) ?></title>
  <meta name="csrf-name" content="<?= csrf_token() ?>"><meta name="csrf-hash" content="<?= csrf_hash() ?>">
  <meta name="theme-color" content="#F1F5F9" media="(prefers-color-scheme: light)"><meta name="theme-color" content="#000000" media="(prefers-color-scheme: dark)">
  <link rel="icon" href="<?= base_url('assets/img/icon.svg') ?>" type="image/svg+xml">
  <script>(function(){try{var t=localStorage.getItem('theme')||'auto'}catch(e){t='auto'}if(t==='auto')t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.dataset.bsTheme=t})()</script>
  <link rel="stylesheet" href="<?= asset('vendor/bootstrap.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendor/icons/bootstrap-icons.min.css') ?>">
  <?php if (! empty($datatable)): ?><link rel="stylesheet" href="<?= asset('vendor/dataTables.bootstrap5.min.css') ?>"><?php endif ?>
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
