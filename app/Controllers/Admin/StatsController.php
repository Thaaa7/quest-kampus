<?php

namespace App\Controllers\Admin;

use App\Models\Building;
use App\Models\Report;
use App\Models\Room;
use App\Support\Categories;
use App\Support\Format;
use App\Support\Request;

class StatsController
{
    public const PERIODS = [7 => '7 hari terakhir', 30 => '30 hari terakhir', 90 => '90 hari terakhir'];

    public function __invoke(Request $request): string
    {
        $days = array_key_exists($request->integer('periode'), self::PERIODS) ? $request->integer('periode') : 30;
        $since = today()->modify("-{$days} days")->format('Y-m-d H:i:s');

        // Ruangan dengan laporan aktif terbanyak.
        $activeRooms = [];
        foreach (Room::where('id IN (SELECT room_id FROM reports WHERE '.Report::OPEN.')') as $room) {
            $open = $room->openReports;
            $activeRooms[] = [
                'room' => $room,
                'open' => count($open),
                'urgent' => count(array_filter($open, fn (Report $r) => $r->is_urgent)),
                'status_label' => $room->conditionLabel(),
                'tone' => $room->conditionTone(),
            ];
        }
        usort($activeRooms, fn ($a, $b) => [$b['urgent'], $b['open']] <=> [$a['urgent'], $a['open']]);
        $activeRooms = array_slice($activeRooms, 0, 5);

        // Median durasi perbaikan per gedung.
        $resolved = Report::where("reports.status = 'selesai' AND resolved_at >= ?", [$since]);
        $rejectedCount = Report::count("status = 'ditolak' AND rejected_at >= ?", [$since]);

        $durations = [];
        foreach (Building::all('name') as $b) {
            $seconds = array_map(fn (Report $r) => $r->ageSeconds(), array_filter($resolved, fn (Report $r) => $r->room->building_id === $b->id));
            if ($seconds) {
                $durations[] = ['building' => $b, 'count' => count($seconds), 'median' => (int) median($seconds)];
            }
        }
        usort($durations, fn ($a, $b) => $b['median'] <=> $a['median']);

        // Distribusi kategori laporan (selain ditolak).
        $stmt = db()->prepare("SELECT category, COUNT(*) AS total FROM reports WHERE created_at >= ? AND status <> 'ditolak' GROUP BY category");
        $stmt->execute([$since]);
        $categoryCounts = $stmt->fetchAll(\PDO::FETCH_KEY_PAIR);

        $palette = ['#2563EB', '#D97706', '#16A34A', '#DC2626', '#0EA5E9', '#7C3AED', '#0D9488', '#64748B'];
        $categories = [];
        foreach (array_keys(Categories::ALL) as $idx => $key) {
            $categories[] = [
                'key' => $key,
                'label' => Categories::ALL[$key]['label'],
                'icon' => Categories::ALL[$key]['icon'],
                'total' => (int) ($categoryCounts[$key] ?? 0),
                'color' => $palette[$idx % count($palette)],
            ];
        }
        usort($categories, fn ($a, $b) => $b['total'] <=> $a['total']);

        // Tren 8 minggu terakhir: Laporan Masuk vs Selesai.
        $thisWeek = new \DateTimeImmutable('monday this week');
        $weekStart = $thisWeek->modify('-7 weeks');
        $incoming = array_map(fn ($d) => strtotime($d), db()->query("SELECT created_at FROM reports WHERE created_at >= '{$weekStart->format('Y-m-d H:i:s')}'")->fetchAll(\PDO::FETCH_COLUMN));
        $done = array_map(fn ($d) => strtotime($d), db()->query("SELECT resolved_at FROM reports WHERE status = 'selesai' AND resolved_at >= '{$weekStart->format('Y-m-d H:i:s')}'")->fetchAll(\PDO::FETCH_COLUMN));

        $weeks = [];
        for ($ago = 7; $ago >= 0; $ago--) {
            $start = $thisWeek->modify("-{$ago} weeks");
            [$from, $to] = [$start->getTimestamp(), $start->modify('+1 week')->getTimestamp()];
            $inWeek = fn (array $times) => count(array_filter($times, fn ($t) => $t >= $from && $t < $to));
            $weeks[] = ['label' => Format::dayMonth($start), 'masuk' => $inWeek($incoming), 'selesai' => $inWeek($done)];
        }

        $allResolvedSeconds = array_map(fn (Report $r) => $r->ageSeconds(), $resolved);

        return view('admin.stats', [
            'days' => $days,
            'periods' => self::PERIODS,
            'activeRooms' => $activeRooms,
            'durations' => $durations,
            'categories' => $categories,
            'weeks' => $weeks,
            'kpi' => [
                'open' => Report::count(Report::OPEN),
                'urgent' => Report::count(Report::OPEN.' AND is_urgent = 1'),
                'resolved' => count($resolved),
                'rejected' => $rejectedCount,
                'median_seconds' => $allResolvedSeconds ? (int) median($allResolvedSeconds) : null,
                'rooms_total' => Room::count(),
            ],
            'hasData' => $resolved || $categoryCounts || $activeRooms,
        ]);
    }
}
