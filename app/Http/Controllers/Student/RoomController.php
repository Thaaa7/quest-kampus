<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\Room;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    /** Membuka profil ruangan lewat scan / upload QR token. */
    public function show(Request $request, string $token)
    {
        $room = Room::where('qr_token', $token)->with('building')->firstOrFail();

        // Catat timestamp pindai QR ruangan pada sesi sebagai jalur verifikasi cepat.
        $request->session()->put("scans.{$room->id}", now()->timestamp);

        return $this->renderRoom($request, $room, true);
    }

    /** Membuka profil ruangan langsung dari dashboard / daftar gedung tanpa scan QR. */
    public function showById(Request $request, Room $room)
    {
        $room->load('building');

        return $this->renderRoom($request, $room, false);
    }

    private function renderRoom(Request $request, Room $room, bool $viaQr)
    {
        $room->load(['openReports' => fn ($q) => $q->withCount('confirmations')->with('reporter')->orderByDesc('is_urgent')->oldest()]);

        $history = $room->reports()
            ->where('status', Report::SELESAI)
            ->latest('resolved_at')
            ->take(3)
            ->get();

        $user = $request->user();
        $confirmedIds = $user->confirmations()->whereIn('report_id', $room->openReports->pluck('id'))->pluck('report_id')->all();

        return view('student.room', [
            'room' => $room,
            'viaQr' => $viaQr,
            'history' => $history,
            'confirmedIds' => $confirmedIds,
            'user' => $user,
        ]);
    }
}
