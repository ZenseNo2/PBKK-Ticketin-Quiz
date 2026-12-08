<?php

namespace App\Services\Gateway;

use App\Services\DomainException;

/**
 * Gateway simulasi untuk development/testing. Callback ditandatangani HMAC-SHA256
 * dan diproses lewat endpoint webhook yang sama dengan gateway sungguhan.
 */
class SandboxGateway implements PaymentGatewayInterface
{
    public function __construct(private readonly string $secret)
    {
        if ($secret === '') {
            throw new \RuntimeException('payment.webhookSecret belum diatur di .env');
        }
    }

    public function createCharge(array $payment, array $booking): string
    {
        $digits = str_pad((string) random_int(0, 99_999_999), 8, '0', STR_PAD_LEFT);

        return match ($payment['payment_method']) {
            'va_bca'          => '39010' . $digits . '01',
            'va_mandiri'      => '88908' . $digits . '02',
            'qris'            => 'TIKETIN-SANDBOX-QRIS|' . $payment['payment_reference'] . '|' . (int) $payment['amount'],
            'ewallet'         => '0812' . $digits,
            'manual_transfer' => config('Payment')->manualAccount,
            default           => throw new DomainException('Metode pembayaran tidak dikenal.'),
        };
    }

    public function sign(string $rawBody): string
    {
        return hash_hmac('sha256', $rawBody, $this->secret);
    }

    public function verifySignature(string $rawBody, string $signature): bool
    {
        return $signature !== '' && hash_equals($this->sign($rawBody), $signature);
    }

    public function parse(array $payload): array
    {
        return [
            'event_id'  => (string) ($payload['event_id'] ?? ''),
            'reference' => (string) ($payload['reference'] ?? ''),
            'amount'    => (float) ($payload['amount'] ?? -1),
            'status'    => ['settlement' => 'Paid', 'deny' => 'Failed', 'expire' => 'Expired'][$payload['transaction_status'] ?? ''] ?? '',
        ];
    }

    /** Payload callback simulasi, siap dikirim ke /webhooks/payment. */
    public function simulate(array $payment, string $outcome): array
    {
        $body = json_encode([
            'event_id'           => 'evt_' . bin2hex(random_bytes(10)),
            'reference'          => $payment['payment_reference'],
            'amount'             => (float) $payment['amount'],
            'transaction_status' => $outcome === 'success' ? 'settlement' : 'deny',
            'sent_at'            => date('c'),
        ]);

        return ['body' => $body, 'signature' => $this->sign($body)];
    }
}
