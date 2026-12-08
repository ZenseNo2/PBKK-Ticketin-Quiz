<?php $this->setVar('datatable', true); ?>
<?= $this->extend('layouts/admin') ?><?= $this->section('content') ?>
<header class="large-title"><h1>Pesanan</h1></header>
<div class="stack"><?= partial('seg_filter', ['base' => 'admin/bookings', 'status' => $status, 'options' => ['' => 'Semua', 'Pending' => 'Menunggu', 'Paid' => 'Lunas', 'Expired' => 'Kedaluwarsa', 'Cancelled' => 'Dibatalkan', 'Refunded' => 'Refund']]) ?>
<div class="table-card"><table class="table-ios" data-dt><thead><tr><th>Booking</th><th>Acara</th><th class="r">Tiket</th><th class="r">Total</th><th>Tanggal</th><th>Status</th></tr></thead><tbody>
<?php foreach ($bookings as $b): ?><tr><td><a class="t num text-nowrap" href="<?= site_url('admin/bookings/' . $b['booking_code']) ?>"><?= esc($b['booking_code']) ?></a><div class="s"><?= esc($b['buyer_name']) ?></div></td><td><?= esc($b['event_name']) ?></td><td class="r"><?= $b['qty'] ?></td><td class="r" data-order="<?= $b['total_amount'] ?>"><?= harga($b['total_amount']) ?></td><td class="text-nowrap" data-order="<?= $b['booking_date'] ?>"><?= tgl($b['booking_date'], 'short', true) ?></td><td><?= badge($b['status']) ?></td></tr><?php endforeach ?>
</tbody></table></div></div>
<?= $this->endSection() ?>
