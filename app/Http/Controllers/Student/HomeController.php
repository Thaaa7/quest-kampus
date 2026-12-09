<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Report;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        $latest = Report::open()
            ->where(fn ($q) => $q->where('reporter_id', $user->id)
                ->orWhereHas('confirmations', fn ($c) => $c->where('user_id', $user->id)))
            ->with('room.building')
            ->withCount('confirmations')
            ->latest()
            ->first();

        // Status gedung diringkas tanpa tautan QR agar qr_token tetap terlindungi.
        $buildings = Building::with('rooms.openReports')->orderBy('name')->get()->map(function (Building $b) {
            $openCount = $b->rooms->sum(fn ($r) => $r->openReports->count());
            $urgentCount = $b->rooms->sum(fn ($r) => $r->openReports->where('is_urgent', true)->count());
            $tone = $urgentCount > 0 ? 'red' : ($openCount > 0 ? 'amber' : 'green');
            $statusLabel = $urgentCount > 0 ? "{$urgentCount} Mendesak" : ($openCount > 0 ? 'Perhatian' : 'Normal');

            return [
                'id' => $b->id,
                'code' => $b->code,
                'name' => $b->name,
                'rooms' => $b->rooms->count(),
                'open' => $openCount,
                'urgent' => $urgentCount,
                'tone' => $tone,
                'status_label' => $statusLabel,
            ];
        });

        // Laporan ditolak tidak ditampilkan pada feed publik internal.
        $activity = Report::with(['room.building'])
            ->withCount('confirmations')
            ->whereIn('status', [Report::MENUNGGU, Report::SEDANG_DIKERJAKAN, Report::SELESAI])
            ->latest('updated_at')
            ->take(5)
            ->get();

        return view('student.home', [
            'user' => $user,
            'latest' => $latest,
            'buildings' => $buildings,
            'activity' => $activity,
            'validCount' => $user->validReportsCount(),
        ]);
    }
}
