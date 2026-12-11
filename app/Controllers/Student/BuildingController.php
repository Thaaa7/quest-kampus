<?php

namespace App\Controllers\Student;

use App\Models\Building;
use App\Support\Request;

class BuildingController
{
    public function show(Request $request, Building $building): string
    {
        $rooms = $building->rooms;

        $openCount = 0;
        $urgentCount = 0;
        foreach ($rooms as $room) {
            foreach ($room->openReports as $report) {
                $openCount++;
                $urgentCount += $report->is_urgent ? 1 : 0;
            }
        }
        $tone = $urgentCount > 0 ? 'red' : ($openCount > 0 ? 'amber' : 'green');
        $statusLabel = $urgentCount > 0 ? "{$urgentCount} Mendesak" : ($openCount > 0 ? 'Ada Laporan Aktif' : 'Normal');

        return view('student.building', [
            'building' => $building,
            'rooms' => $rooms,
            'summary' => [
                'open' => $openCount,
                'urgent' => $urgentCount,
                'tone' => $tone,
                'status_label' => $statusLabel,
            ],
        ]);
    }
}
