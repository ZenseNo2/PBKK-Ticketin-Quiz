<div class="toasts" aria-live="polite"></div>
<?php if ($m = session('success')): ?><span data-flash="ok" data-msg="<?= esc($m, 'attr') ?>" hidden></span><?php endif ?>
<?php if ($m = session('error')): ?><span data-flash="err" data-msg="<?= esc($m, 'attr') ?>" hidden></span><?php endif ?>
<script src="<?= asset('vendor/bootstrap.bundle.min.js') ?>"></script>
<?php if (! empty($datatable)): ?>
<script src="<?= asset('vendor/jquery.min.js') ?>"></script><script src="<?= asset('vendor/dataTables.min.js') ?>"></script><script src="<?= asset('vendor/dataTables.bootstrap5.min.js') ?>"></script>
<?php endif ?>
<script src="<?= asset('js/app.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
