<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/** Konfigurasi gateway pembayaran. Nilai dapat ditimpa lewat .env (payment.*). */
class Payment extends BaseConfig
{
    /** Driver aktif. Gateway nyata cukup mengimplementasikan PaymentGatewayInterface. */
    public string $driver = 'sandbox';

    /** Kunci rahasia HMAC untuk verifikasi signature webhook. */
    public string $webhookSecret = '';

    public array $methods = [
        'qris'            => ['label' => 'QRIS', 'desc' => 'Semua aplikasi bank & e-wallet', 'icon' => 'qr-code', 'color' => 'red'],
        'va_bca'          => ['label' => 'BCA Virtual Account', 'desc' => 'Konfirmasi otomatis', 'icon' => 'bank', 'color' => 'blue'],
        'va_mandiri'      => ['label' => 'Mandiri Virtual Account', 'desc' => 'Konfirmasi otomatis', 'icon' => 'bank2', 'color' => 'indigo'],
        'ewallet'         => ['label' => 'E-Wallet', 'desc' => 'GoPay, OVO, DANA, ShopeePay', 'icon' => 'wallet2', 'color' => 'green'],
        'manual_transfer' => ['label' => 'Transfer Bank Manual', 'desc' => 'Unggah bukti, diverifikasi admin', 'icon' => 'receipt', 'color' => 'orange'],
    ];

    public string $manualAccount = 'Bank TIKETIN Demo · 000-123-4567 a.n. TIKETIN';
}
