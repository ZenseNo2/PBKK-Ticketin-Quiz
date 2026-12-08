<?php

namespace App\Services\Gateway;

/** Kontrak gateway pembayaran. Implementasikan ini untuk Midtrans, Xendit, dsb. */
interface PaymentGatewayInterface
{
    /** Buat tagihan; kembalikan kode bayar (nomor VA, string QRIS, dsb). */
    public function createCharge(array $payment, array $booking): string;

    /** Verifikasi signature callback terhadap isi mentah request. */
    public function verifySignature(string $rawBody, string $signature): bool;

    /**
     * Normalisasi payload callback.
     *
     * @return array{event_id:string, reference:string, amount:float, status:string}
     */
    public function parse(array $payload): array;
}
