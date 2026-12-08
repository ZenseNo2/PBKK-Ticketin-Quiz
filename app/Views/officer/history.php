<?php $this->setVar('datatable', true); ?>
<?= $this->extend('layouts/admin') ?><?= $this->section('content') ?>
<header class="large-title"><div><h1>Riwayat check-in</h1><p>Semua pemindaian tiket, diterima maupun ditolak.</p></div></header>
<div class="table-card"><table class="table-ios" data-dt><thead><tr><th>Peserta</th><th>Acara</th><th>Hasil</th><th>Petugas</th><th>Waktu</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><div class="t"><?= esc($r['attendee_name']) ?></div><div class="s"><?= esc($r['ticket_name']) ?> · <?= esc($r['ticket_code']) ?></div></td><td><?= esc($r['event_name']) ?></td><td><?= badge($r['status']) ?><?php if ($r['status'] === 'Rejected'): ?><div class="s mt-1"><?= esc($r['note']) ?></div><?php endif ?></td><td><?= esc($r['officer_name']) ?></td><td data-order="<?= $r['checkin_time'] ?>" class="text-nowrap"><?= tgl($r['checkin_time'], 'short', true) ?></td></tr><?php endforeach ?>
</tbody></table></div>
<?= $this->endSection() ?>
