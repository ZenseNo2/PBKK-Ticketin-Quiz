<?php $this->setVar('datatable', true); ?>
<?= $this->extend('layouts/admin') ?><?= $this->section('content') ?>
<header class="large-title"><h1>E-ticket</h1></header>
<div class="stack"><?= partial('seg_filter', ['base' => 'admin/e-tickets', 'status' => $status, 'options' => ['' => 'Semua', 'Valid' => 'Valid', 'Used' => 'Sudah dipakai', 'Cancelled' => 'Dibatalkan']]) ?>
<div class="table-card"><table class="table-ios" data-dt><thead><tr><th>Peserta</th><th>Kode tiket</th><th>Acara</th><th>Terbit</th><th>Check-in</th><th>Status</th></tr></thead><tbody>
<?php foreach ($tickets as $t): ?><tr><td><div class="t"><?= esc($t['attendee_name']) ?></div><div class="s"><?= esc($t['attendee_email'] ?: '—') ?></div></td><td class="num text-nowrap"><?= esc($t['ticket_code']) ?><div class="s"><?= esc($t['booking_code']) ?></div></td><td><?= esc($t['event_name']) ?><div class="s"><?= esc($t['ticket_name']) ?></div></td><td class="text-nowrap" data-order="<?= $t['issued_at'] ?>"><?= tgl($t['issued_at'], 'short') ?></td><td class="text-nowrap" data-order="<?= $t['checkin_time'] ?>"><?= $t['checkin_time'] ? tgl($t['checkin_time'], 'short', true) : '—' ?></td><td><?= badge($t['status']) ?></td></tr><?php endforeach ?>
</tbody></table></div></div>
<?= $this->endSection() ?>
