<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Quest;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        $latest = Quest::open()
            ->where(fn ($q) => $q->where('reporter_id', $user->id)
                ->orWhereHas('confirmations', fn ($c) => $c->where('user_id', $user->id)))
            ->with('room.building')
            ->withCount('confirmations')
            ->latest()
            ->first();

        // Status gedung hanya ditampilkan, tanpa tautan: membuka profil ruangan dihitung sebagai pindai QR.
        $buildings = Building::with('rooms.openQuests')->orderBy('name')->get()->map(fn (Building $b) => [
            'name' => $b->name,
            'rooms' => $b->rooms->count(),
            'open' => $b->rooms->sum(fn ($r) => $r->openQuests->count()),
            'lowest' => $b->rooms->sortBy(fn ($r) => $r->hp())->first(),
        ]);

        // Laporan yang ditolak tidak ikut diumumkan.
        $activity = Quest::with('room')
            ->whereIn('status', [Quest::ACTIVE, Quest::IN_PROGRESS, Quest::RESOLVED])
            ->latest('updated_at')
            ->take(5)
            ->get();

        return view('student.home', [
            'user' => $user,
            'latest' => $latest,
            'buildings' => $buildings,
            'activity' => $activity,
            'pendingXp' => $user->pendingXp(),
        ]);
    }
}
