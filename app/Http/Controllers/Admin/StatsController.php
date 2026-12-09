<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Report;
use App\Models\Room;
use App\Support\Categories;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    public const PERIODS = [7 => '7 hari terakhir', 30 => '30 hari terakhir', 90 => '90 hari terakhir'];

    public function __invoke(Request $request)
    {
        $days = array_key_exists($request->integer('periode'), self::PERIODS) ? $request->integer('periode') : 30;
        $since = now()->subDays($days)->startOfDay();

        // Ruangan dengan laporan aktif terbanyak.
        $activeRooms = Room::with(['building', 'openReports' => fn ($q) => $q->withCount('confirmations')])
            ->whereHas('openReports')
            ->get()
            ->map(fn (Room $room) => [
                'room' => $room,
                'open' => $room->openReports->count(),
                'urgent' => $room->openReports->where('is_urgent', true)->count(),
                'status_label' => $room->conditionLabel(),
                'tone' => $room->conditionTone(),
            ])
            ->sortByDesc(fn ($row) => [$row['urgent'], $row['open']])
            ->take(5)
            ->values();

        // Median durasi perbaikan per gedung.
        $resolved = Report::where('status', Report::SELESAI)->where('resolved_at', '>=', $since)->with('room')->get();
        $rejectedCount = Report::where('status', Report::DITOLAK)->where('rejected_at', '>=', $since)->count();

        $durations = Building::orderBy('name')->get()->map(function (Building $b) use ($resolved) {
            $seconds = $resolved->filter(fn (Report $r) => $r->room->building_id === $b->id)
                ->map(fn (Report $r) => $r->ageSeconds())
                ->sort()->values();

            return [
                'building' => $b,
                'count' => $seconds->count(),
                'median' => $seconds->isEmpty() ? null : (int) $seconds->median(),
            ];
        })->filter(fn ($row) => $row['count'] > 0)->sortByDesc('median')->values();

        // Distribusi kategori laporan (selain ditolak).
        $categoryCounts = Report::where('created_at', '>=', $since)
            ->where('status', '!=', Report::DITOLAK)
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $palette = ['#2563EB', '#D97706', '#16A34A', '#DC2626', '#0EA5E9', '#7C3AED', '#0D9488', '#64748B'];
        $categories = collect(Categories::ALL)->values()->map(function ($c, $idx) use ($categoryCounts, $palette) {
            $keys = Categories::keys();
            $key = $keys[$idx];

            return [
                'key' => $key,
                'label' => $c['label'],
                'icon' => $c['icon'],
                'total' => (int) ($categoryCounts[$key] ?? 0),
                'color' => $palette[$idx % count($palette)],
            ];
        })->sortByDesc('total')->values();

        // Tren 8 minggu terakhir: Laporan Masuk vs Selesai.
        $weekStart = now()->startOfWeek()->subWeeks(7);
        $incomingDates = Report::where('created_at', '>=', $weekStart)->pluck('created_at');
        $resolvedDates = Report::where('status', Report::SELESAI)->where('resolved_at', '>=', $weekStart)->pluck('resolved_at');

        $weeks = collect(range(7, 0))->map(function ($ago) use ($incomingDates, $resolvedDates) {
            $start = now()->startOfWeek()->subWeeks($ago);
            $end = $start->copy()->endOfWeek();

            return [
                'label' => $start->translatedFormat('j M'),
                'masuk' => $incomingDates->filter(fn ($d) => $d->between($start, $end))->count(),
                'selesai' => $resolvedDates->filter(fn ($d) => $d->between($start, $end))->count(),
            ];
        })->values();

        $allResolvedSeconds = $resolved->map(fn (Report $r) => $r->ageSeconds())->sort()->values();

        return view('admin.stats', [
            'days' => $days,
            'periods' => self::PERIODS,
            'activeRooms' => $activeRooms,
            'durations' => $durations,
            'categories' => $categories,
            'weeks' => $weeks,
            'kpi' => [
                'open' => Report::open()->count(),
                'urgent' => Report::open()->where('is_urgent', true)->count(),
                'resolved' => $resolved->count(),
                'rejected' => $rejectedCount,
                'median_seconds' => $allResolvedSeconds->isEmpty() ? null : (int) $allResolvedSeconds->median(),
                'rooms_total' => Room::count(),
            ],
            'hasData' => $resolved->isNotEmpty() || $categoryCounts->isNotEmpty() || $activeRooms->isNotEmpty(),
        ]);
    }
}
