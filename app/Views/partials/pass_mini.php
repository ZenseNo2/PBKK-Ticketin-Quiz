<a class="pass pass-mini pass-<?= esc($t['category_color'], 'attr') ?> <?= $t['status'] !== 'Valid' ? 'used' : '' ?>" href="<?= site_url('customer/tickets/' . $t['ticket_code']) ?>">
  <div class="pass-top"><span class="clip"><?= esc($t['category_name']) ?></span><span class="r"><small><?= esc($t['ticket_name']) ?></small></span></div>
  <img class="pass-hero" src="<?= poster_url($t['poster']) ?>" alt="">
  <div class="pass-body"><h3><?= esc($t['event_name']) ?></h3><dl class="pass-grid mb-0"><div><dt>Tanggal</dt><dd><?= tgl($t['event_date'], 'short') ?></dd></div><div><dt>Jam</dt><dd><?= jam($t['start_time']) ?> WIB</dd></div><div><dt>Peserta</dt><dd><?= esc($t['attendee_name']) ?></dd></div><div><dt>Status</dt><dd><?= esc(status_label($t['status'])[0]) ?></dd></div></dl></div>
</a>
