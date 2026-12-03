<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Visit;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the admin dashboard with summary statistics, charts, and recent visits.
     */
    public function index(): View
    {
        $today = now()->toDateString();
        $weekStart = now()->startOfWeek()->toDateString();
        $weekEnd = now()->endOfWeek()->toDateString();

        $stats = [
            'total_guests' => Guest::query()->count(),
            'visits_today' => Visit::query()->whereDate('visit_date', $today)->count(),
            'visits_week' => Visit::query()
                ->whereDate('visit_date', '>=', $weekStart)
                ->whereDate('visit_date', '<=', $weekEnd)
                ->count(),
            'visits_month' => Visit::query()
                ->whereYear('visit_date', now()->year)
                ->whereMonth('visit_date', now()->month)
                ->count(),
        ];

        // Daily chart: last 14 days
        $dailyStart = now()->subDays(13)->startOfDay();
        $dailyRecords = Visit::query()
            ->whereDate('visit_date', '>=', $dailyStart->toDateString())
            ->get(['id', 'visit_date'])
            ->groupBy(fn (Visit $visit) => $visit->visit_date->format('Y-m-d'));

        $dailyLabels = [];
        $dailyCounts = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $key = $day->format('Y-m-d');
            $dailyLabels[] = $day->translatedFormat('d M');
            $dailyCounts[] = isset($dailyRecords[$key]) ? $dailyRecords[$key]->count() : 0;
        }

        // Monthly chart: last 12 months
        $monthStart = now()->subMonths(11)->startOfMonth();
        $monthlyRecords = Visit::query()
            ->whereDate('visit_date', '>=', $monthStart->toDateString())
            ->get(['id', 'visit_date'])
            ->groupBy(fn (Visit $visit) => $visit->visit_date->format('Y-m'));

        $monthlyLabels = [];
        $monthlyCounts = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->subMonths($i)->startOfMonth();
            $key = $month->format('Y-m');
            $monthlyLabels[] = $month->translatedFormat('M Y');
            $monthlyCounts[] = isset($monthlyRecords[$key]) ? $monthlyRecords[$key]->count() : 0;
        }

        $recentVisits = Visit::query()
            ->with('guest')
            ->orderByDesc('visit_date')
            ->orderByDesc('check_in_time')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'stats',
            'dailyLabels',
            'dailyCounts',
            'monthlyLabels',
            'monthlyCounts',
            'recentVisits'
        ));
    }
}
