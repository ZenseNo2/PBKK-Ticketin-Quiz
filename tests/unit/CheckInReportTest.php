<?php

use App\Services\ReportService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\TiketinTestCase;

/**
 * @internal
 */
final class CheckInReportTest extends TiketinTestCase
{
    public function testValidTicketChecksInOnce(): void
    {
        $t  = $this->payNow($this->book(1))[0];
        $r1 = service('tickets')->checkIn($t['qr_token'], $this->event['id'], $this->u['officer']);
        $r2 = service('tickets')->checkIn($t['qr_token'], $this->event['id'], $this->u['officer']);
        $this->assertTrue($r1['ok']);
        $this->assertFalse($r2['ok']);
        $this->assertSame('used', $r2['reason']);
        $this->seeInDatabase('check_ins', ['e_ticket_id' => $t['id'], 'status' => 'Accepted', 'officer_id' => $this->u['officer']['id'], 'event_id' => $this->event['id']]);
        $this->assertSame(1, $this->db->table('check_ins')->where('status', 'Accepted')->countAllResults());
        $this->assertSame(1, $this->db->table('check_ins')->where('status', 'Rejected')->countAllResults());
    }

    public function testManualCodeWorks(): void
    {
        $t = $this->payNow($this->book(1))[0];
        $this->assertTrue(service('tickets')->checkIn(strtolower($t['ticket_code']), $this->event['id'], $this->u['officer'])['ok']);
    }

    public function testUnknownAndWrongEventRejected(): void
    {
        $t = $this->payNow($this->book(1))[0];
        $this->assertSame('unknown', service('tickets')->checkIn(str_repeat('a', 64), $this->event['id'], $this->u['officer'])['reason']);
        $r = service('tickets')->checkIn($t['qr_token'], $this->event['id'] + 99, $this->u['officer']);
        $this->assertSame('wrong_event', $r['reason']);
        $this->assertNull($r['ticket']);
        $this->assertSame('Valid', $this->col('e_tickets', $t['id']));
    }

    public function testOnlyAssignedOfficerMayScan(): void
    {
        $t    = $this->payNow($this->book(1))[0];
        $data = ['event_id' => $this->event['id'], 'code' => $t['qr_token']];
        $this->send('officer2', 'officer/scan', $data)->assertStatus(403);
        $this->send('organizer2', 'officer/scan', $data)->assertStatus(403);
        $ok = $this->send('officer', 'officer/scan', $data);
        $ok->assertStatus(200);
        $this->assertTrue(json_decode($ok->getJSON(), true)['ok'] ?? json_decode($ok->response()->getBody(), true)['ok']);
    }

    public function testAttendanceCount(): void
    {
        $t = $this->payNow($this->book(3));
        service('tickets')->checkIn($t[0]['qr_token'], $this->event['id'], $this->u['officer']);
        $this->assertSame(['used' => 1, 'total' => 3], service('tickets')->attendance($this->event['id']));
    }

    public function testReportsTotalsAndScope(): void
    {
        $this->payNow($this->book(2));
        $this->book(1); // pending, tidak dihitung
        $r = service('report')->build('revenue', [], $this->u['admin']);
        $this->assertEquals(500000, $r['totals']['gross']);
        $this->assertEquals(2, $r['totals']['tickets']);
        $this->assertCount(1, service('report')->build('sales', [], $this->u['organizer'])['rows']);

        foreach (array_keys(ReportService::TYPES) as $type) {
            $this->assertSame([], service('report')->build($type, [], $this->u['organizer2'])['rows'], $type);
        }
    }

    public function testPeriodFilter(): void
    {
        $this->payNow($this->book(1));
        $f = ['from' => date('Y-m-d', strtotime('+1 day')), 'to' => null];
        $this->assertSame([], service('report')->build('sales', $f, $this->u['admin'])['rows']);
        $this->assertEquals(0, service('report')->build('revenue', $f, $this->u['admin'])['totals']['gross']);
    }

    public function testExportsAreRealFiles(): void
    {
        $this->payNow($this->book(1));
        $this->db->table('e_tickets')->update(['attendee_name' => '=HYPERLINK("http://x")']);

        foreach (array_keys(ReportService::TYPES) as $type) {
            $r = service('report')->build($type, [], $this->u['admin']);
            $this->assertStringStartsWith('%PDF', service('report')->pdf($r, 'Periode', $this->u['admin']), $type);
            $tmp = tempnam(sys_get_temp_dir(), 'x');
            file_put_contents($tmp, service('report')->excel($r, 'Periode'));
            $sheet = IOFactory::load($tmp)->getActiveSheet();
            $this->assertSame(array_values($r['columns'])[0], $sheet->getCell('A4')->getValue());
            if ($type === 'attendees') {
                $this->assertSame('s', $sheet->getCell('B5')->getDataType()); // formula injection jadi teks biasa
            }
            unlink($tmp);
        }
    }

    public function testTicketPdfAndQr(): void
    {
        $t = $this->payNow($this->book(1));
        $this->assertStringStartsWith('%PDF', service('tickets')->pdf($t));
        $this->assertStringStartsWith('data:image/svg+xml;base64,', service('qrcode')->dataUri($t[0]['qr_token']));
    }
}
