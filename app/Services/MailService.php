<?php

namespace App\Services;

/** Email transaksi. Tanpa SMTP, email disimpan ke writable/mails agar mudah diperiksa saat development. */
class MailService
{
    public function sendTickets(int $bookingId): void
    {
        if (setting('send_email') !== '1') {
            return;
        }

        try {
            $tickets = service('tickets')->query()->where('b.id', $bookingId)->orderBy('t.id')->get()->getResultArray();
            $booking = db_connect()->table('bookings')->where('id', $bookingId)->get()->getRowArray();
            if ($tickets === []) {
                return;
            }
            $this->send(
                $booking['buyer_email'],
                'E-Ticket ' . $tickets[0]['event_name'] . ' (' . $booking['booking_code'] . ')',
                view('emails/tickets', ['tickets' => $tickets, 'booking' => $booking]),
                [['name' => 'e-ticket-' . $booking['booking_code'] . '.pdf', 'data' => service('tickets')->pdf($tickets)]]
            );
        } catch (\Throwable $e) {
            log_message('error', 'Email e-ticket gagal: {msg}', ['msg' => $e->getMessage()]);
        }
    }

    public function sendReset(array $user, string $url): void
    {
        $this->send($user['email'], 'Atur ulang kata sandi TIKETIN', view('emails/reset', ['user' => $user, 'url' => $url]));
    }

    private function send(string $to, string $subject, string $html, array $attachments = []): void
    {
        $cfg = config('Email');
        if ($cfg->SMTPHost === '') {
            $base = WRITEPATH . 'mails/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3));
            if (ENVIRONMENT !== 'testing') {
                file_put_contents($base . '.html', '<!-- To: ' . esc($to) . ' | Subject: ' . esc($subject) . " -->\n" . $html);
                foreach ($attachments as $a) {
                    file_put_contents($base . '-' . $a['name'], $a['data']);
                }
            }

            return;
        }

        $email = service('email', null, false);
        $email->setMailType('html');
        $email->setFrom($cfg->fromEmail, $cfg->fromName);
        $email->setTo($to);
        $email->setSubject($subject);
        $email->setMessage($html);
        foreach ($attachments as $a) {
            $email->attach($a['data'], 'attachment', $a['name'], 'application/pdf');
        }
        if (! $email->send(false)) {
            log_message('error', 'Email gagal dikirim: {subject}', ['subject' => $subject]);
        }
    }
}
