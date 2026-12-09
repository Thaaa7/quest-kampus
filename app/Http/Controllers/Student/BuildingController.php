<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Building;

class BuildingController extends Controller
{
    public function show(Building $building)
    {
        $rooms = $building->rooms()
            ->with('openReports')
            ->orderBy('floor')
            ->orderBy('code')
            ->get();

        $openCount = $rooms->sum(fn ($r) => $r->openReports->count());
        $urgentCount = $rooms->sum(fn ($r) => $r->openReports->where('is_urgent', true)->count());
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
