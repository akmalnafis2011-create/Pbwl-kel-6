<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Visit;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Shuchkin\SimpleXLSXGen;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {
    }

    /**
     * Display the visit report page with period filters, chart, and table.
     */
    public function index(Request $request): View
    {
        $filter = $this->extractFilter($request);
        $query = $this->reportService->buildQuery(
            $filter['start'],
            $filter['end'],
            $filter['search'],
            $filter['status']
        );

        $totalVisits = (clone $query)->count();
        $totalGuests = (clone $query)->distinct('guest_id')->count('guest_id');
        $visits = $query->paginate(15)->withQueryString();

        $chartData = $this->reportService->buildChartData(
            $filter['start'],
            $filter['end'],
            $filter['search'],
            $filter['status']
        );

        $periods = ReportService::PERIODS;
        $statuses = Visit::STATUSES;

        return view('admin.reports.index', compact(
            'filter',
            'totalVisits',
            'totalGuests',
            'visits',
            'chartData',
            'periods',
            'statuses'
        ));
    }

    /**
     * Render a printable report matching the selected filters.
     */
    public function print(Request $request): View
    {
        $filter = $this->extractFilter($request);
        $visits = $this->reportService->buildQuery(
            $filter['start'],
            $filter['end'],
            $filter['search'],
            $filter['status']
        )->get();

        $totalVisits = $visits->count();
        $totalGuests = $visits->pluck('guest_id')->unique()->count();
        $setting = Setting::current();

        return view('admin.reports.print', compact(
            'filter',
            'visits',
            'totalVisits',
            'totalGuests',
            'setting'
        ));
    }

    /**
     * Export the filtered report as a PDF file.
     */
    public function exportPdf(Request $request): Response
    {
        $filter = $this->extractFilter($request);
        $visits = $this->reportService->buildQuery(
            $filter['start'],
            $filter['end'],
            $filter['search'],
            $filter['status']
        )->get();

        $totalVisits = $visits->count();
        $totalGuests = $visits->pluck('guest_id')->unique()->count();
        $setting = Setting::current();

        $pdf = Pdf::loadView('admin.reports.pdf', compact(
            'filter',
            'visits',
            'totalVisits',
            'totalGuests',
            'setting'
        ))->setPaper('a4', 'landscape');

        $filename = 'laporan-kunjungan-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Export the filtered report as an Excel (.xlsx) file.
     */
    public function exportExcel(Request $request): Response
    {
        $filter = $this->extractFilter($request);
        $visits = $this->reportService->buildQuery(
            $filter['start'],
            $filter['end'],
            $filter['search'],
            $filter['status']
        )->get();

        $setting = Setting::current();

        $rows = [
            ['<b>LAPORAN KUNJUNGAN BUKU TAMU DIGITAL</b>'],
            ['Instansi: ' . $this->safeCell($setting->institution_name)],
            ['Periode: ' . $this->safeCell($filter['label'])],
            ['Total Kunjungan: ' . $visits->count() . ' | Total Tamu Unik: ' . $visits->pluck('guest_id')->unique()->count()],
            [],
            [
                '<b>No</b>',
                '<b>No. Kunjungan</b>',
                '<b>Tanggal</b>',
                '<b>Jam Masuk</b>',
                '<b>Nama Tamu</b>',
                '<b>NIK</b>',
                '<b>Instansi / Asal</b>',
                '<b>No. Telepon</b>',
                '<b>Tujuan Kunjungan</b>',
                '<b>Bertemu Dengan</b>',
                '<b>Status</b>',
            ],
        ];

        foreach ($visits as $index => $visit) {
            $rows[] = [
                $index + 1,
                $this->safeCell($visit->visit_number),
                $visit->visit_date?->format('d/m/Y') ?? '-',
                $visit->formatted_check_in_time,
                $this->safeCell($visit->guest?->name ?? '-'),
                $this->safeCell($visit->guest?->nik ?? '-'),
                $this->safeCell($visit->guest?->institution ?? '-'),
                $this->safeCell($visit->guest?->phone ?? '-'),
                $this->safeCell($visit->purpose),
                $this->safeCell($visit->person_to_meet),
                $this->safeCell($visit->status),
            ];
        }

        $xlsx = SimpleXLSXGen::fromArray($rows, 'Laporan Kunjungan');
        $filename = 'laporan-kunjungan-' . now()->format('Ymd-His') . '.xlsx';

        return response((string) $xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Extract and normalize filter inputs from the request.
     *
     * @return array{period: string, start: \Carbon\Carbon, end: \Carbon\Carbon, label: string, start_date: string, end_date: string, search: ?string, status: ?string}
     */
    private function extractFilter(Request $request): array
    {
        $period = $request->string('period', 'month')->toString();
        $startDate = $request->string('start_date')->trim()->toString() ?: null;
        $endDate = $request->string('end_date')->trim()->toString() ?: null;
        $search = $request->string('search')->trim()->toString() ?: null;
        $status = $request->string('status')->trim()->toString() ?: null;

        $resolved = $this->reportService->resolveFilter($period, $startDate, $endDate);

        return [
            ...$resolved,
            'start_date' => $resolved['start']->toDateString(),
            'end_date' => $resolved['end']->toDateString(),
            'search' => $search,
            'status' => $status,
        ];
    }

    /**
     * Escape HTML entities and neutralize spreadsheet formula prefixes.
     */
    private function safeCell(?string $value): string
    {
        $text = (string) ($value ?? '-');
        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@'], true)) {
            $text = "'" . $text;
        }

        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
