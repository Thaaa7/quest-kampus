<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\Request;

class MyReportsController extends Controller
{
    private const TABS = [
        'aktif' => [Report::MENUNGGU, Report::SEDANG_DIKERJAKAN],
        'selesai' => [Report::SELESAI],
        'ditolak' => [Report::DITOLAK],
    ];

    public function __invoke(Request $request)
    {
        $user = $request->user();
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'aktif';

        $mine = fn () => Report::query()->where(function ($q) use ($user) {
            $q->where('reporter_id', $user->id)
                ->orWhereHas('confirmations', fn ($c) => $c->where('user_id', $user->id));
        });

        $counts = collect(self::TABS)->map(fn ($statuses) => $mine()->whereIn('status', $statuses)->count());

        $reports = $mine()
            ->whereIn('status', self::TABS[$tab])
            ->with(['room.building', 'technician'])
            ->withCount('confirmations')
            ->orderByDesc('is_urgent')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('student.my-reports', [
            'tab' => $tab,
            'counts' => $counts,
            'reports' => $reports,
            'user' => $user,
            'validCount' => $user->validReportsCount(),
        ]);
    }
}
