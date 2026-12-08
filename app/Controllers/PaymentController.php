<?php

namespace App\Controllers;

use App\Services\DomainException;
use App\Services\Gateway\SandboxGateway;
use Dompdf\Dompdf;

class PaymentController extends BaseController
{
    // ---------- Customer ----------

    public function store()
    {
        $booking = service('booking')->findByCode((string) $this->request->getPost('booking_code'));
        if (! $booking || (int) $booking['user_id'] !== (int) $this->user()['id']) {
            $this->notFound('Booking tidak ditemukan.');
        }

        return $this->attempt(function () use ($booking) {
            $payment = service('payment')->create($booking, (string) $this->request->getPost('payment_method'));

            return $payment['payment_method'] === 'free'
                ? redirect()->to('customer/bookings/' . $booking['booking_code'])->with('success', 'Tiket gratis Anda sudah terbit.')
                : redirect()->to('customer/payments/' . $payment['payment_reference']);
        });
    }

    public function show(string $ref): string
    {
        service('booking')->expireOverdue();
        $payment = $this->own($ref);
        $booking = service('booking')->findByCode($payment['booking_code']);

        return view('customer/payment', [
            'title'   => 'Pembayaran',
            'p'       => $payment,
            'b'       => $booking,
            'method'  => pay_method($payment['payment_method']),
            'qr'      => $payment['payment_method'] === 'qris' ? service('qrcode')->dataUri($payment['pay_code']) : null,
            'sandbox' => config('Payment')->driver === 'sandbox' && ENVIRONMENT !== 'production',
        ]);
    }

    public function status(string $ref)
    {
        service('booking')->expireOverdue();
        $p = $this->own($ref);

        return $this->response->setJSON(['payment' => $p['payment_status'], 'booking' => $p['booking_status']]);
    }

    public function proof(string $ref)
    {
        $payment = $this->own($ref);
        if (! $this->validate(['proof' => ['label' => 'Bukti transfer', 'rules' => 'uploaded[proof]|max_size[proof,3072]|is_image[proof]|mime_in[proof,image/jpeg,image/png,image/webp]|ext_in[proof,jpg,jpeg,png,webp]']])) {
            return $this->backWithErrors();
        }

        return $this->attempt(function () use ($payment) {
            $file = $this->request->getFile('proof');
            $name = bin2hex(random_bytes(16)) . '.' . ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$file->getMimeType()];
            service('payment')->attachProof($payment, $name);
            $file->move(WRITEPATH . 'proofs', $name); // di luar folder publik

            return redirect()->back()->with('success', 'Bukti terkirim. Kami akan memverifikasinya.');
        });
    }

    /** Sandbox saja: hasilkan callback bertanda tangan yang lalu dikirim browser ke /webhooks/payment. */
    public function simulate(string $ref)
    {
        $payment = $this->own($ref);
        $gateway = service('payment')->gateway();
        if (! $gateway instanceof SandboxGateway || $payment['payment_status'] !== 'Pending' || $payment['payment_method'] === 'manual_transfer') {
            return $this->response->setStatusCode(409)->setJSON(['message' => 'Pembayaran ini tidak dapat disimulasikan.']);
        }

        return $this->response->setJSON($gateway->simulate($payment, $this->request->getPost('outcome') === 'fail' ? 'fail' : 'success'));
    }

    /** Bukti transaksi PDF. */
    public function receipt(string $code)
    {
        $booking = service('booking')->findByCode($code);
        $payment = $booking ? db_connect()->table('payments')->where('booking_id', $booking['id'])->whereIn('payment_status', ['Paid', 'Refunded'])->get()->getRowArray() : null;
        if (! $payment || (int) $booking['user_id'] !== (int) $this->user()['id']) {
            $this->notFound('Bukti transaksi belum tersedia.');
        }
        $pdf = new Dompdf();
        $pdf->loadHtml(view('pdf/receipt', ['b' => $booking, 'p' => $payment, 'items' => service('booking')->items((int) $booking['id'])]));
        $pdf->setPaper('A5');
        $pdf->render();

        return $this->file($pdf->output(), 'bukti-' . $code . '.pdf');
    }

    private function own(string $ref): array
    {
        $p = $this->find($ref);
        if (! $p || (int) $p['user_id'] !== (int) $this->user()['id']) {
            $this->notFound('Pembayaran tidak ditemukan.');
        }

        return $p;
    }

    private function find(string $ref): ?array
    {
        return db_connect()->table('payments p')
            ->select('p.*, b.booking_code, b.status AS booking_status, b.user_id, b.buyer_name, b.buyer_email, b.expired_at, e.event_name, e.organizer_id, v.name AS verifier')
            ->join('bookings b', 'b.id = p.booking_id')->join('events e', 'e.id = b.event_id')->join('users v', 'v.id = p.verified_by', 'left')
            ->where('p.payment_reference', $ref)->get()->getRowArray();
    }

    // ---------- Webhook ----------

    public function webhook()
    {
        $r = service('payment')->handleWebhook((string) $this->request->getBody(), $this->request->getHeaderLine('X-Signature'));

        return $this->response->setStatusCode($r['code'])->setJSON(['result' => $r['result']]);
    }

    // ---------- Pengelola ----------

    public function index(): string
    {
        service('booking')->expireOverdue();
        $status = (string) $this->request->getGet('status');
        $b      = db_connect()->table('payments p')->select('p.*, b.booking_code, b.buyer_name, e.event_name')
            ->join('bookings b', 'b.id = p.booking_id')->join('events e', 'e.id = b.event_id');
        service('access')->scopeByEvent($b, $this->user(), 'e.organizer_id');
        if ($status === 'verify') {
            $b->where('p.payment_status', 'Pending')->where('p.proof_file IS NOT NULL');
        } elseif ($status !== '') {
            $b->where('p.payment_status', $status);
        }

        return view('admin/payments/index', ['title' => 'Pembayaran', 'payments' => $b->orderBy('p.id', 'DESC')->limit(1000)->get()->getResultArray(), 'status' => $status]);
    }

    public function adminShow(string $ref): string
    {
        $p = $this->managed($ref);

        return view('admin/payments/show', [
            'title' => 'Detail Pembayaran',
            'p'     => $p,
            'logs'  => db_connect()->table('payment_logs')->where('payment_id', $p['id'])->orderBy('id', 'DESC')->get()->getResultArray(),
        ]);
    }

    public function proofFile(string $ref)
    {
        $p    = $this->managed($ref);
        $path = WRITEPATH . 'proofs/' . basename((string) $p['proof_file']);
        if (! $p['proof_file'] || ! is_file($path)) {
            $this->notFound('Bukti tidak ditemukan.');
        }

        return $this->response->setHeader('Content-Type', mime_content_type($path))->setBody(file_get_contents($path));
    }

    public function verify(string $ref)
    {
        $p = $this->managed($ref);

        return $this->attempt(function () use ($p) {
            $this->assertManual($p);
            $result = service('payment')->settle((int) $p['id'], (int) $this->user()['id'], 'Diverifikasi manual');
            if ($result !== 'paid') {
                throw new DomainException('Pembayaran tidak dapat diselesaikan: booking sudah ditutup.');
            }

            return redirect()->back()->with('success', 'Pembayaran diverifikasi, e-ticket diterbitkan.');
        });
    }

    public function reject(string $ref)
    {
        $p = $this->managed($ref);

        return $this->attempt(function () use ($p) {
            $this->assertManual($p);
            service('payment')->fail((int) $p['id'], 'Failed', 'Bukti transfer ditolak', (int) $this->user()['id']);

            return redirect()->back()->with('success', 'Bukti transfer ditolak. Customer dapat mencoba lagi.');
        });
    }

    public function refund(string $code)
    {
        $booking = service('booking')->findByCode($code);
        if (! $booking || ! service('access')->canManageEvent($this->user(), $booking)) {
            $this->notFound('Booking tidak ditemukan.');
        }

        return $this->attempt(function () use ($booking) {
            service('payment')->refund($booking, (int) $this->user()['id']);

            return redirect()->back()->with('success', 'Refund dicatat, tiket dibatalkan, stok dikembalikan.');
        });
    }

    private function assertManual(array $p): void
    {
        if ($p['payment_status'] !== 'Pending' || $p['payment_method'] !== 'manual_transfer' || ! $p['proof_file']) {
            throw new DomainException('Hanya transfer manual yang sudah ada buktinya yang dapat diverifikasi.');
        }
    }

    private function managed(string $ref): array
    {
        $p = $this->find($ref);
        if (! $p || ! service('access')->canManageEvent($this->user(), $p)) {
            $this->notFound('Pembayaran tidak ditemukan.');
        }

        return $p;
    }
}
