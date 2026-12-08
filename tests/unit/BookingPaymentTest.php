<?php

use App\Services\BookingService;
use App\Services\DomainException;
use Tests\Support\TiketinTestCase;

/**
 * @internal
 */
final class BookingPaymentTest extends TiketinTestCase
{
    public function testTotalMatchesPrdExample(): void
    {
        $this->assertSame(505000.0, BookingService::total(500000, 5000)['total_amount']);
        $this->assertSame(0.0, BookingService::total(0, 5000)['admin_fee']);
    }

    public function testBookingReservesStockAndSnapshotsPrice(): void
    {
        $b = $this->book(2);
        $this->assertSame([2, 0], $this->stock());
        $this->assertEquals(505000, $b['total_amount']);
        $this->db->table('ticket_categories')->where('id', $this->ticketId)->update(['price' => 999]);
        $this->assertEquals(250000, service('booking')->items($b['id'])[0]['unit_price']);
    }

    public function testBookingCodesAreUnique(): void
    {
        $this->assertNotSame($this->book(1)['booking_code'], $this->book(1)['booking_code']);
    }

    public function testCannotOversell(): void
    {
        $id = $this->makeTicket(['quota' => 3]);
        $this->book(2, $id);

        try {
            $this->book(2, $id);
            $this->fail('seharusnya ditolak');
        } catch (DomainException $e) {
            $this->assertStringContainsString('sisa tiket hanya 1', $e->getMessage());
        }
        $this->assertSame([2, 0], $this->stock($id));
    }

    public function testFailedBookingLeavesNoTrace(): void
    {
        $soldOut = $this->makeTicket(['quota' => 1, 'sold_qty' => 1]);
        $who     = [['name' => 'A B C']];

        try {
            service('booking')->create($this->u['customer'], $this->event, [$this->ticketId => 1, $soldOut => 1], [$this->ticketId => $who, $soldOut => $who], ['name' => 'x', 'email' => 'x@t.test', 'phone' => '1']);
            $this->fail('seharusnya ditolak');
        } catch (DomainException) {
        }
        $this->assertSame([0, 0], $this->stock());
        $this->assertSame(0, $this->db->table('bookings')->countAllResults());
    }

    /** @dataProvider unsellable */
    public function testRefusesUnsellableTickets(array $over, string $msg): void
    {
        $id = $this->makeTicket($over);
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage($msg);
        $this->book(1, $id);
    }

    public static function unsellable(): array
    {
        return [
            'habis'       => [['quota' => 1, 'sold_qty' => 1], 'tiket habis'],
            'nonaktif'    => [['status' => 'inactive'], 'tidak dijual'],
            'belum mulai' => [['sale_start' => date('Y-m-d H:i:s', time() + 200000)], 'belum dibuka'],
            'sudah tutup' => [['sale_end' => date('Y-m-d H:i:s', time() - 200000)], 'sudah ditutup'],
        ];
    }

    public function testMaxPerOrder(): void
    {
        $this->expectExceptionMessage('maksimal 4');
        $this->book(5);
    }

    public function testDatabaseRejectsNegativeStock(): void
    {
        $this->expectException(\CodeIgniter\Database\Exceptions\DatabaseException::class);
        $this->db->query('UPDATE ticket_categories SET sold_qty = quota + 1 WHERE id = ?', [$this->ticketId]);
    }

    public function testExpiryReleasesStockOnce(): void
    {
        $b = $this->book(3);
        $p = service('payment')->create($b, 'qris');
        $this->db->table('bookings')->where('id', $b['id'])->update(['expired_at' => date('Y-m-d H:i:s', time() - 60)]);
        $this->assertSame(1, service('booking')->expireOverdue());
        $this->assertSame(0, service('booking')->expireOverdue());
        $this->assertSame([0, 0], $this->stock());
        $this->assertSame('Expired', $this->col('bookings', $b['id']));
        $this->assertSame('Expired', $this->col('payments', $p['id'], 'payment_status'));
    }

    public function testCancelReleasesStockAndCannotRepeat(): void
    {
        $b = $this->book(2);
        service('booking')->cancel($b);
        $this->assertSame([0, 0], $this->stock());
        $this->expectException(DomainException::class);
        service('booking')->cancel($b);
    }

    public function testPaidCallbackIssuesTickets(): void
    {
        $tickets = $this->payNow($this->book(2));
        $this->assertCount(2, $tickets);
        $this->assertSame([0, 2], $this->stock());
        $this->assertSame('Paid', $tickets[0]['booking_status']);
        $this->assertNotSame($tickets[0]['qr_token'], $tickets[1]['qr_token']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $tickets[0]['qr_token']);
    }

    public function testDuplicateCallbackIsIgnored(): void
    {
        $b = $this->book(2);
        $p = service('payment')->create($b, 'qris');
        $c = $this->gatewayCall($p, ['event_id' => 'evt_sama']);
        $this->assertSame('paid', service('payment')->handleWebhook($c['body'], $c['signature'])['result']);
        $this->assertSame('duplicate', service('payment')->handleWebhook($c['body'], $c['signature'])['result']);
        $c2 = $this->gatewayCall($p, ['event_id' => 'evt_lain']);
        $this->assertSame('already_paid', service('payment')->handleWebhook($c2['body'], $c2['signature'])['result']);
        $this->assertSame(2, $this->db->table('e_tickets')->countAllResults());
        $this->assertSame([0, 2], $this->stock());
        $this->assertSame(3, $this->db->table('payment_logs')->countAllResults());
    }

    public function testBadSignatureRejectedAndLogged(): void
    {
        $b = $this->book(1);
        $p = service('payment')->create($b, 'qris');
        $c = $this->gatewayCall($p);
        $r = service('payment')->handleWebhook($c['body'], str_repeat('0', 64));
        $this->assertSame(401, $r['code']);
        $this->assertSame('Pending', $this->col('bookings', $b['id']));
        $this->seeInDatabase('payment_logs', ['signature_valid' => 0]);
    }

    public function testAmountMismatchRejected(): void
    {
        $b = $this->book(1);
        $p = service('payment')->create($b, 'qris');
        $c = $this->gatewayCall($p, ['amount' => 1]);
        $this->assertSame('amount_mismatch', service('payment')->handleWebhook($c['body'], $c['signature'])['result']);
        $this->assertSame('Pending', $this->col('bookings', $b['id']));
    }

    public function testLatePaymentDoesNotReviveBooking(): void
    {
        $b = $this->book(1);
        $p = service('payment')->create($b, 'qris');
        service('booking')->cancel($b);
        $c = $this->gatewayCall($p);
        $this->assertSame('booking_closed', service('payment')->handleWebhook($c['body'], $c['signature'])['result']);
        $this->assertSame(0, $this->db->table('e_tickets')->countAllResults());
        $this->assertStringContainsString('perlu refund', $this->col('payments', $p['id'], 'note'));
    }

    public function testFailedPaymentAllowsRetry(): void
    {
        $b = $this->book(1);
        $p = service('payment')->create($b, 'qris');
        $c = $this->gatewayCall($p, ['transaction_status' => 'deny']);
        $this->assertSame('failed', service('payment')->handleWebhook($c['body'], $c['signature'])['result']);
        $this->assertSame('Pending', $this->col('bookings', $b['id']));
        $this->assertCount(1, $this->payNow($b));
    }

    public function testFreeTicketIsIssuedWithoutGateway(): void
    {
        $id = $this->makeTicket(['price' => 0]);
        $b  = $this->book(1, $id);
        service('payment')->create($b, 'free');
        $this->assertSame('Paid', $this->col('bookings', $b['id']));
        $this->assertSame([0, 1], $this->stock($id));
    }

    public function testManualTransferNeedsVerification(): void
    {
        $b = $this->book(1);
        $p = service('payment')->create($b, 'manual_transfer');
        service('payment')->attachProof($p, 'bukti.jpg');
        $this->assertSame('Pending', $this->col('bookings', $b['id']));
        $this->send('admin', 'admin/payments/' . $p['payment_reference'] . '/verify')->assertRedirect();
        $this->assertSame('Paid', $this->col('bookings', $b['id']));
        $this->assertEquals($this->u['admin']['id'], $this->col('payments', $p['id'], 'verified_by'));
    }

    public function testRefundCancelsTicketsAndRestoresStock(): void
    {
        $b = $this->book(2);
        $t = $this->payNow($b);
        service('payment')->refund($b, $this->u['admin']['id']);
        $this->assertSame([0, 0], $this->stock());
        $this->assertSame('Cancelled', $this->col('e_tickets', $t[0]['id']));
        $this->assertSame('cancelled', service('tickets')->checkIn($t[0]['qr_token'], $this->event['id'], $this->u['officer'])['ok'] ? '' : 'cancelled');
    }

    public function testRefundRefusedAfterCheckIn(): void
    {
        $b = $this->book(1);
        $t = $this->payNow($b);
        service('tickets')->checkIn($t[0]['qr_token'], $this->event['id'], $this->u['officer']);
        $this->expectException(DomainException::class);
        service('payment')->refund($b, $this->u['admin']['id']);
    }
}
