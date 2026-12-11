<?php

namespace App\Controllers\Student;

use App\Models\Building;
use App\Models\Report;
use App\Support\Request;

class HomeController
{
    public function __invoke(Request $request): string
    {
        $user = $request->user();

        $latest = Report::first(
            Report::OPEN.' AND (reports.reporter_id = ? OR reports.id IN (SELECT report_id FROM report_confirmations WHERE user_id = ?)) ORDER BY created_at DESC, id DESC',
            [$user->id, $user->id]
        );

        // Status gedung diringkas tanpa tautan QR agar qr_token tetap terlindungi.
        $buildings = [];
        foreach (Building::all('name') as $b) {
            $rooms = $b->rooms;
            $openCount = 0;
            $urgentCount = 0;
            foreach ($rooms as $room) {
                foreach ($room->openReports as $report) {
                    $openCount++;
                    $urgentCount += $report->is_urgent ? 1 : 0;
                }
            }
            $buildings[] = [
                'id' => $b->id,
                'code' => $b->code,
                'name' => $b->name,
                'rooms' => count($rooms),
                'open' => $openCount,
                'urgent' => $urgentCount,
                'tone' => $urgentCount > 0 ? 'red' : ($openCount > 0 ? 'amber' : 'green'),
                'status_label' => $urgentCount > 0 ? "{$urgentCount} Mendesak" : ($openCount > 0 ? 'Perhatian' : 'Normal'),
            ];
        }

        // Laporan ditolak tidak ditampilkan pada feed publik internal.
        $activity = Report::where("reports.status IN ('menunggu', 'sedang_dikerjakan', 'selesai') ORDER BY updated_at DESC, id DESC LIMIT 5");

        return view('student.home', [
            'user' => $user,
            'latest' => $latest,
            'buildings' => $buildings,
            'activity' => $activity,
            'validCount' => $user->validReportsCount(),
        ]);
    }
}
