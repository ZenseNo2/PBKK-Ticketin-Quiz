<?php $left = max(0, $e['quota'] - $e['sold'] - $e['reserved']); ?>
<a class="ev" href="<?= site_url('events/' . $e['slug']) ?>">
  <div class="ev-img"><img src="<?= poster_url($e['poster']) ?>" alt="" loading="lazy"><div class="date-tag"><b><?= date('j', strtotime($e['event_date'])) ?></b><span><?= tgl($e['event_date'], 'month') ?></span></div></div>
  <div class="ev-body"><h3 class="clamp"><?= esc($e['event_name']) ?></h3>
    <div class="ev-meta"><i class="bi bi-geo-alt"></i><span class="clip"><?= esc($e['venue']) ?></span></div>
    <div class="ev-foot"><span class="price"><?= $e['min_price'] > 0 ? '<span class="muted fw-normal small">Mulai </span>' . rupiah($e['min_price']) : 'Gratis' ?></span>
      <?php if ($e['ticket_types'] > 0 && $left < 1): ?><span class="pill pill-red">Habis</span><?php elseif ($e['quota'] > 0 && $left <= $e['quota'] * .15): ?><span class="pill pill-orange">Sisa <?= $left ?></span><?php endif ?></div>
  </div>
</a>
