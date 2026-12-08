<?php
/** Baris form iOS. $name, $label, $type, $value, $attrs, $options, $placeholder */
$errs  = session('errors') ?? [];
$type  ??= 'text'; $attrs ??= ''; $placeholder ??= '';
$val   = $type === 'password' ? '' : old($name, $value ?? '', false);
$id    = 'f_' . preg_replace('/\W+/', '_', $name);
$err   = $errs[$name] ?? null;
$aria  = $err ? ' aria-invalid="true" aria-describedby="' . $id . '_e"' : '';
?>
<div class="field<?= $type === 'textarea' ? ' col' : '' ?>">
  <label for="<?= $id ?>"><?= esc($label) ?></label>
  <?php if ($type === 'select'): ?>
    <select id="<?= $id ?>" name="<?= esc($name, 'attr') ?>" <?= $attrs . $aria ?>>
      <?php foreach ($options as $k => $o): ?><option value="<?= esc((string) $k, 'attr') ?>" <?= (string) $val === (string) $k ? 'selected' : '' ?>><?= esc($o) ?></option><?php endforeach ?>
    </select>
  <?php elseif ($type === 'textarea'): ?>
    <textarea id="<?= $id ?>" name="<?= esc($name, 'attr') ?>" placeholder="<?= esc($placeholder, 'attr') ?>" <?= $attrs . $aria ?>><?= esc((string) $val) ?></textarea>
  <?php else: ?>
    <input id="<?= $id ?>" type="<?= $type ?>" name="<?= esc($name, 'attr') ?>" value="<?= esc((string) $val, 'attr') ?>" placeholder="<?= esc($placeholder, 'attr') ?>" <?= $attrs . $aria ?>>
    <?php if ($type === 'password'): ?><button type="button" class="eye" aria-label="Tampilkan atau sembunyikan"><i class="bi bi-eye"></i></button><?php endif ?>
  <?php endif ?>
  <?php if ($err): ?><div class="err" id="<?= $id ?>_e"><?= esc($err) ?></div><?php endif ?>
</div>
