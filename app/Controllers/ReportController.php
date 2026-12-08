<?php

namespace App\Controllers;

use App\Services\ReportService;

class ReportController extends BaseController
{
    public function index(): string
    {
        [$type, $f] = $this->filters();

        return view('admin/reports/index', [
            'title'  => 'Laporan',
            'type'   => $type,
            'f'      => $f,
            'report' => service('report')->build($type, $f, $this->user()),
            'events' => model('EventModel')->managedBy($this->user())->orderBy('event_name')->findAll(),
        ]);
    }

    public function export()
    {
        [$type, $f] = $this->filters();
        $report     = service('report')->build($type, $f, $this->user());
        $period     = 'Periode: ' . ($f['from'] ? tgl($f['from']) : 'awal') . ' s.d. ' . ($f['to'] ? tgl($f['to']) : 'sekarang');
        $name       = 'laporan-' . $type . '-' . date('Ymd-His');
        $excel      = $this->request->getGet('format') === 'xlsx';
        $this->audit('report.export', $report['title'] . ($excel ? ' (Excel)' : ' (PDF)'));

        return $excel
            ? $this->file(service('report')->excel($report, $period), $name . '.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            : $this->file(service('report')->pdf($report, $period, $this->user()), $name . '.pdf');
    }

    private function filters(): array
    {
        $type = (string) ($this->request->getGet('type') ?: 'sales');
        $date = static fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;

        return [
            isset(ReportService::TYPES[$type]) ? $type : 'sales',
            ['from' => $date($this->request->getGet('from')), 'to' => $date($this->request->getGet('to')), 'event_id' => (int) $this->request->getGet('event_id') ?: null],
        ];
    }
}
