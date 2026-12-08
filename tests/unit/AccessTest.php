<?php

use Tests\Support\TiketinTestCase;

/**
 * Login, RBAC, kepemilikan data, dan manajemen acara lewat HTTP.
 *
 * @internal
 */
final class AccessTest extends TiketinTestCase
{
    public function testLoginSuccessAndFailure(): void
    {
        $ok = $this->withSession([])->call('POST', 'auth/login', ['email' => 'customer@t.test', 'password' => 'Rahasia123']);
        $ok->assertRedirectTo(site_url('customer/dashboard'));
        $_SESSION = [];
        $bad = $this->withSession([])->call('POST', 'auth/login', ['email' => 'customer@t.test', 'password' => 'salah']);
        $bad->assertSessionHas('error', 'Email atau kata sandi salah.');
    }

    public function testInactiveAccountCannotLogin(): void
    {
        $this->db->table('users')->where('id', $this->u['customer']['id'])->update(['status' => 'inactive']);
        $r = $this->withSession([])->call('POST', 'auth/login', ['email' => 'customer@t.test', 'password' => 'Rahasia123']);
        $r->assertSessionHas('error', 'Akun Anda dinonaktifkan. Hubungi admin.');
    }

    public function testRegisterCreatesCustomerWithHashedPassword(): void
    {
        $this->withSession([])->call('POST', 'auth/register', ['name' => 'Baru Sekali', 'email' => 'baru@t.test', 'phone' => '081234567890', 'password' => 'Rahasia123', 'password_confirm' => 'Rahasia123', 'role_id' => 1])->assertRedirect();
        $u = model('UserModel')->withRole()->where('email', 'baru@t.test')->first();
        $this->assertSame('customer', $u['role_name']); // role_id dari form diabaikan
        $this->assertTrue(password_verify('Rahasia123', $u['password']));
    }

    public function testWeakPasswordRejected(): void
    {
        $this->withSession([])->call('POST', 'auth/register', ['name' => 'Baru Sekali', 'email' => 'baru@t.test', 'phone' => '081234567890', 'password' => 'abcdefgh', 'password_confirm' => 'abcdefgh']);
        $this->dontSeeInDatabase('users', ['email' => 'baru@t.test']);
    }

    /** @dataProvider matrix */
    public function testRolePermissions(string $who, string $path, int $status): void
    {
        $this->assertSame($status, $this->actingAs($who)->get($path)->response()->getStatusCode(), "$who $path");
    }

    public static function matrix(): array
    {
        $m    = [];
        $rows = [
            'admin/dashboard'    => ['admin' => 200, 'organizer' => 200, 'officer' => 403, 'customer' => 403],
            'admin/users'        => ['admin' => 200, 'organizer' => 403, 'officer' => 403, 'customer' => 403],
            'admin/settings'     => ['admin' => 200, 'organizer' => 403, 'officer' => 403, 'customer' => 403],
            'admin/events'       => ['admin' => 200, 'organizer' => 200, 'officer' => 403, 'customer' => 403],
            'admin/payments'     => ['admin' => 200, 'organizer' => 200, 'officer' => 403, 'customer' => 403],
            'admin/reports'      => ['admin' => 200, 'organizer' => 200, 'officer' => 403, 'customer' => 403],
            'officer/scan'       => ['admin' => 200, 'organizer' => 200, 'officer' => 200, 'customer' => 403],
            'customer/dashboard' => ['admin' => 403, 'organizer' => 403, 'officer' => 403, 'customer' => 200],
            'profile'            => ['admin' => 200, 'organizer' => 200, 'officer' => 200, 'customer' => 200],
        ];
        foreach ($rows as $path => $roles) {
            foreach ($roles as $who => $code) {
                $m["$who $path"] = [$who, $path, $code];
            }
        }

        return $m;
    }

    public function testPostWithoutCsrfTokenIsRefused(): void
    {
        $this->withCsrf(true);
        $this->expectException(\CodeIgniter\Security\Exceptions\SecurityException::class);
        $this->send('admin', 'admin/categories', ['category_name' => 'Tanpa token']);
    }

    public function testGuestIsSentToLogin(): void
    {
        $this->withSession([])->get('admin/dashboard')->assertRedirectTo(site_url('login'));
    }

    public function testOrganizerCannotTouchOthersEvent(): void
    {
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->actingAs('organizer2')->get('admin/events/' . $this->event['id']);
    }

    public function testCustomerCannotSeeOthersBooking(): void
    {
        $b = $this->book(1);
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->actingAs('customer2')->get('customer/bookings/' . $b['booking_code']);
    }

    public function testCustomerCannotDownloadOthersTicket(): void
    {
        $t = $this->payNow($this->book(1))[0];
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->actingAs('customer2')->get('customer/tickets/' . $t['ticket_code'] . '/pdf');
    }

    public function testOrganizerCannotVerifyOthersPayment(): void
    {
        $p = service('payment')->create($this->book(1), 'manual_transfer');
        service('payment')->attachProof($p, 'x.jpg');
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->send('organizer2', 'admin/payments/' . $p['payment_reference'] . '/verify');
    }

    public function testEventCreateEditArchive(): void
    {
        $d = ['event_name' => 'Acara Baru', 'category_id' => $this->event['category_id'], 'description' => 'x', 'event_date' => date('Y-m-d', strtotime('+9 days')), 'start_time' => '09:00', 'end_time' => '11:00', 'venue' => 'Aula', 'address' => 'Jalan'];
        $this->send('organizer', 'admin/events', $d)->assertRedirect();
        $e = model('EventModel', false)->where('slug', 'acara-baru')->first();
        $this->assertSame('draft', $e['status']);
        $this->assertEquals($this->u['organizer']['id'], $e['organizer_id']);

        $this->send('organizer', 'admin/events/' . $e['id'], ['_method' => 'PUT', 'event_name' => 'Acara Ubah'] + $d)->assertRedirect();
        $this->seeInDatabase('events', ['id' => $e['id'], 'event_name' => 'Acara Ubah']);

        $this->book(1);
        $this->send('organizer', 'admin/events/' . $this->event['id'], ['_method' => 'DELETE'])->assertRedirect();
        $this->seeInDatabase('events', ['id' => $this->event['id'], 'status' => 'archived', 'deleted_at' => null]);
        $this->send('organizer', 'admin/events/' . $e['id'], ['_method' => 'DELETE'])->assertRedirect();
        $this->assertNull(model('EventModel', false)->find($e['id']));
    }

    public function testOrganizerPublishNeedsApproval(): void
    {
        $this->db->table('events')->where('id', $this->event['id'])->update(['status' => 'draft']);
        $this->send('organizer', 'admin/events/' . $this->event['id'] . '/status', ['status' => 'published']);
        $this->seeInDatabase('events', ['id' => $this->event['id'], 'status' => 'pending_review']);
        $this->send('admin', 'admin/events/' . $this->event['id'] . '/status', ['status' => 'published']);
        $this->seeInDatabase('events', ['id' => $this->event['id'], 'status' => 'published']);
    }

    public function testQuotaCannotDropBelowUsedStock(): void
    {
        $this->book(3);
        $d = ['_method' => 'PUT', 'ticket_name' => 'VIP', 'price' => 1, 'quota' => 2, 'max_per_order' => 2, 'sale_start' => '2026-01-01T00:00', 'sale_end' => '2027-01-01T00:00', 'status' => 1];
        $this->send('organizer', 'admin/tickets/' . $this->ticketId, $d)->assertSessionHas('error');
        $this->seeInDatabase('ticket_categories', ['id' => $this->ticketId, 'quota' => 10]);
    }

    public function testDraftEventHiddenFromPublic(): void
    {
        $this->db->table('events')->where('id', $this->event['id'])->update(['status' => 'draft']);
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->withSession([])->get('events/konser-tes');
    }

    public function testSearchIsSafeFromSqlInjectionAndXss(): void
    {
        $r = $this->withSession([])->get('events', ['q' => "' OR 1=1 -- <script>alert(1)</script>"]);
        $r->assertStatus(200);
        $this->assertStringNotContainsString('<script>alert(1)', (string) $r->response()->getBody());
        $this->assertStringNotContainsString('Konser Tes', (string) $r->response()->getBody());
    }

    public function testStoredXssIsEscaped(): void
    {
        $this->db->table('events')->where('id', $this->event['id'])->update(['event_name' => '<img src=x onerror=alert(1)>']);
        $this->assertStringNotContainsString('<img src=x onerror', (string) $this->withSession([])->get('events/konser-tes')->response()->getBody());
    }

    public function testPasswordResetLinkWorksOnce(): void
    {
        $token = bin2hex(random_bytes(32));
        $this->db->table('password_resets')->insert(['user_id' => $this->u['customer']['id'], 'token_hash' => hash('sha256', $token), 'expires_at' => date('Y-m-d H:i:s', time() + 600)]);
        $d = ['token' => $token, 'password' => 'SandiBaru1', 'password_confirm' => 'SandiBaru1'];
        $this->withSession([])->call('POST', 'auth/reset', $d)->assertRedirectTo(site_url('login'));
        $this->assertTrue(password_verify('SandiBaru1', model('UserModel', false)->find($this->u['customer']['id'])['password']));
        $this->withSession([])->call('POST', 'auth/reset', $d)->assertRedirectTo(site_url('forgot-password'));
    }

    public function testWebhookNeedsNoSessionButNeedsSignature(): void
    {
        $p = service('payment')->create($this->book(1), 'qris');
        $c = $this->gatewayCall($p);
        $this->withSession([])->withBody($c['body'])->call('POST', 'webhooks/payment')->assertStatus(401);
        $this->withSession([])->withHeaders(['X-Signature' => $c['signature']])->withBody($c['body'])->call('POST', 'webhooks/payment')->assertStatus(200);
        $this->assertSame(1, $this->db->table('e_tickets')->countAllResults());
    }
}
