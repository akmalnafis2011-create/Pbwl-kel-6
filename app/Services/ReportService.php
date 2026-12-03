<?php

namespace App\Services;

use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class ReportService
{
    public const PERIODS = [
        'today' => 'Hari Ini',
        'week' => 'Minggu Ini',
        'month' => 'Bulan Ini',
        'year' => 'Tahun Ini',
        'custom' => 'Rentang Tanggal Kustom',
    ];

    /**
     * Resolve start/end dates and label for the requested report filter.
     *
     * @return array{period: string, start: Carbon, end: Carbon, label: string}
     */
    public function resolveFilter(string $period, ?string $startDate = null, ?string $endDate = null): array
    {
        $now = now();

        if (! array_key_exists($period, self::PERIODS)) {
            $period = 'month';
        }

        return match ($period) {
            'today' => [
                'period' => 'today',
                'start' => $now->copy()->startOfDay(),
                'end' => $now->copy()->endOfDay(),
                'label' => 'Hari Ini (' . $now->translatedFormat('d M Y') . ')',
            ],
            'week' => [
                'period' => 'week',
                'start' => $now->copy()->startOfWeek(),
                'end' => $now->copy()->endOfWeek(),
                'label' => 'Minggu Ini (' . $now->copy()->startOfWeek()->translatedFormat('d M') . ' - ' . $now->copy()->endOfWeek()->translatedFormat('d M Y') . ')',
            ],
            'year' => [
                'period' => 'year',
                'start' => $now->copy()->startOfYear(),
                'end' => $now->copy()->endOfYear(),
                'label' => 'Tahun ' . $now->format('Y'),
            ],
            'custom' => $this->resolveCustomRange($startDate, $endDate),
            default => [
                'period' => 'month',
                'start' => $now->copy()->startOfMonth(),
                'end' => $now->copy()->endOfMonth(),
                'label' => 'Bulan ' . $now->translatedFormat('F Y'),
            ],
        };
    }

    /**
     * Build the Eloquent query for visits within the given filter.
     */
    public function buildQuery(Carbon $start, Carbon $end, ?string $search = null, ?string $status = null): Builder
    {
        return Visit::query()
            ->with('guest')
            ->whereDate('visit_date', '>=', $start->toDateString())
            ->whereDate('visit_date', '<=', $end->toDateString())
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($search, function (Builder $query) use ($search) {
                $term = '%' . trim($search) . '%';
                $query->where(function (Builder $sub) use ($term) {
                    $sub->where('visit_number', 'like', $term)
                        ->orWhere('purpose', 'like', $term)
                        ->orWhere('person_to_meet', 'like', $term)
                        ->orWhereHas('guest', function (Builder $guestQuery) use ($term) {
                            $guestQuery->where('name', 'like', $term)
                                ->orWhere('institution', 'like', $term);
                        });
                });
            })
            ->orderByDesc('visit_date')
            ->orderByDesc('check_in_time')
            ->orderByDesc('id');
    }

    /**
     * Build chart labels and values for the report range.
     *
     * @return array{labels: list<string>, counts: list<int>}
     */
    public function buildChartData(Carbon $start, Carbon $end, ?string $search = null, ?string $status = null): array
    {
        $visits = $this->buildQuery($start, $end, $search, $status)
            ->get(['id', 'visit_date']);

        $totalDays = $start->diffInDays($end) + 1;

        if ($totalDays > 45) {
            $grouped = $visits->groupBy(fn (Visit $visit) => $visit->visit_date->format('Y-m'));
            $labels = [];
            $counts = [];
            $cursor = $start->copy()->startOfMonth();
            $last = $end->copy()->startOfMonth();

            while ($cursor->lte($last)) {
                $key = $cursor->format('Y-m');
                $labels[] = $cursor->translatedFormat('M Y');
                $counts[] = isset($grouped[$key]) ? $grouped[$key]->count() : 0;
                $cursor->addMonth();
            }

            return ['labels' => $labels, 'counts' => $counts];
        }

        $grouped = $visits->groupBy(fn (Visit $visit) => $visit->visit_date->format('Y-m-d'));
        $labels = [];
        $counts = [];
        $cursor = $start->copy()->startOfDay();
        $last = $end->copy()->startOfDay();

        while ($cursor->lte($last)) {
            $key = $cursor->format('Y-m-d');
            $labels[] = $cursor->translatedFormat('d M');
            $counts[] = isset($grouped[$key]) ? $grouped[$key]->count() : 0;
            $cursor->addDay();
        }

        return ['labels' => $labels, 'counts' => $counts];
    }

    /**
     * @return array{period: string, start: Carbon, end: Carbon, label: string}
     */
    private function resolveCustomRange(?string $startDate, ?string $endDate): array
    {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : now()->startOfMonth();
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : now()->endOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return [
            'period' => 'custom',
            'start' => $start,
            'end' => $end,
            'label' => $start->translatedFormat('d M Y') . ' - ' . $end->translatedFormat('d M Y'),
        ];
    }
}
