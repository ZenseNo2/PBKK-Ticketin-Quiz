<?php

namespace Tests\Support;

use App\Database\Seeds\RoleSeeder;
use CodeIgniter\Config\Services;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/** Dasar semua tes: database tiketin_test dimigrasi ulang tiap tes + data minimal. */
abstract class TiketinTestCase extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $refresh   = true;
    protected $namespace = 'App';
    protected $seed      = RoleSeeder::class;

    protected array $u = [];
    protected array $event;
    protected int $ticketId;

    protected function setUp(): void
    {
        parent::setUp();
        Services::reset(true);
        \CodeIgniter\Config\Factories::reset('config');
        $this->mockSession();
        $this->withCsrf(false);
        helper('tiketin');
        config('Payment')->webhookSecret = 'rahasia-tes';
        service('settings')->set('send_email', '0');

        foreach (['admin', 'organizer', 'organizer2' => 'organizer', 'officer', 'officer2' => 'officer', 'customer', 'customer2' => 'customer'] as $k => $role) {
            $key = is_int($k) ? $role : $k;
            $rid = $this->db->table('roles')->where('role_name', $role)->get()->getRow('id');
            $this->db->table('users')->insert(['role_id' => $rid, 'name' => ucfirst($key), 'email' => $key . '@t.test', 'phone' => '081234567890', 'password' => password_hash('Rahasia123', PASSWORD_BCRYPT, ['cost' => 4]), 'status' => 'active']);
            $this->u[$key] = ['id' => $this->db->insertID(), 'name' => ucfirst($key), 'email' => $key . '@t.test', 'phone' => '081234567890', 'role_name' => $role];
        }
        $this->db->table('event_categories')->insert(['category_name' => 'Konser']);
        $this->db->table('events')->insert([
            'organizer_id' => $this->u['organizer']['id'], 'category_id' => $this->db->insertID(), 'event_name' => 'Konser Tes', 'slug' => 'konser-tes', 'event_date' => date('Y-m-d', strtotime('+5 days')),
            'start_time' => '19:00', 'end_time' => '22:00', 'venue' => 'Gedung', 'address' => 'Jalan', 'status' => 'published',
        ]);
        $this->event    = model('EventModel', false)->find($this->db->insertID());
        $this->ticketId = $this->makeTicket();
        $this->db->table('event_officers')->insert(['event_id' => $this->event['id'], 'officer_id' => $this->u['officer']['id']]);
    }

    protected function makeTicket(array $over = []): int
    {
        $this->db->table('ticket_categories')->insert($over + [
            'event_id' => $this->event['id'], 'ticket_name' => 'VIP', 'price' => 250000, 'quota' => 10, 'max_per_order' => 4,
            'sale_start' => date('Y-m-d H:i:s', strtotime('-1 day')), 'sale_end' => date('Y-m-d H:i:s', strtotime('+4 days')), 'status' => 'active',
        ]);

        return (int) $this->db->insertID();
    }

    protected function book(int $qty = 2, ?int $ticketId = null, string $who = 'customer'): array
    {
        $ticketId ??= $this->ticketId;
        $names = array_map(static fn ($i) => ['name' => 'Peserta ' . $i, 'email' => ''], range(1, $qty));

        return service('booking')->create($this->u[$who], $this->event, [$ticketId => $qty], [$ticketId => $names], ['name' => 'Pemesan', 'email' => 'a@t.test', 'phone' => '081234567890']);
    }

    protected function gatewayCall(array $payment, array $over = []): array
    {
        $body = json_encode($over + ['event_id' => 'evt_' . bin2hex(random_bytes(6)), 'reference' => $payment['payment_reference'], 'amount' => (float) $payment['amount'], 'transaction_status' => 'settlement']);

        return ['body' => $body, 'signature' => hash_hmac('sha256', $body, 'rahasia-tes')];
    }

    protected function payNow(array $booking): array
    {
        $p = service('payment')->create($booking, 'qris');
        $c = $this->gatewayCall($p);
        service('payment')->handleWebhook($c['body'], $c['signature']);

        return service('tickets')->query()->where('b.id', $booking['id'])->orderBy('t.id')->get()->getResultArray();
    }

    protected function stock(?int $id = null): array
    {
        $t = $this->db->table('ticket_categories')->where('id', $id ?? $this->ticketId)->get()->getRowArray();

        return [(int) $t['reserved_qty'], (int) $t['sold_qty']];
    }

    protected function col(string $table, int $id, string $col = 'status'): string
    {
        return $this->db->table($table)->where('id', $id)->get()->getRow($col);
    }

    protected function actingAs(string $who): static
    {
        return $this->withSession(['user_id' => $this->u[$who]['id']]);
    }

    /** CSRF diuji tersendiri (AccessTest); tes lain mematikannya agar fokus ke aturan bisnis. */
    protected function withCsrf(bool $on): void
    {
        $f = config('Filters');
        if ($on) {
            $f->globals = (new \Config\Filters())->globals;
        } else {
            unset($f->globals['before']['csrf']);
            $f->globals['before'] = array_filter($f->globals['before'], static fn ($v) => $v !== 'csrf');
        }
        Services::injectMock('filters', new \CodeIgniter\Filters\Filters($f, service('request'), service('response')));
        Services::resetSingle('filters');
    }

    protected function send(string $who, string $path, array $data = [])
    {
        $method = $data['_method'] ?? 'POST';
        unset($data['_method']);
        if ($method !== 'POST') { // sama seperti form asli: body urlencoded
            service('superglobals')->setPostArray($data);
            $this->withBody(http_build_query($data))->withHeaders(['Content-Type' => 'application/x-www-form-urlencoded']);
        }

        return $this->actingAs($who)->call($method, $path, $data);
    }
}
