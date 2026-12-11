<?php

namespace App\Controllers\Student;

use App\Models\Report;
use App\Models\ReportConfirmation;
use App\Models\Room;
use App\Support\Request;

class RoomController
{
    /** Membuka profil ruangan lewat scan / upload QR token. */
    public function show(Request $request, string $token): string
    {
        $room = Room::findByToken($token) ?? abort(404);

        // Catat waktu pindai QR ruangan pada sesi sebagai jalur verifikasi cepat.
        $_SESSION['scans'][$room->id] = time();

        return $this->renderRoom($request, $room, true);
    }

    /** Membuka profil ruangan langsung dari dashboard / daftar gedung tanpa scan QR. */
    public function showById(Request $request, Room $room): string
    {
        return $this->renderRoom($request, $room, false);
    }

    private function renderRoom(Request $request, Room $room, bool $viaQr): string
    {
        $history = Report::where("room_id = ? AND reports.status = 'selesai' ORDER BY resolved_at DESC LIMIT 3", [$room->id]);

        $user = $request->user();
        $openIds = array_map(fn (Report $r) => $r->id, $room->openReports);
        $confirmedIds = [];
        if ($openIds) {
            $marks = implode(',', array_fill(0, count($openIds), '?'));
            $confirmedIds = array_map(
                fn (ReportConfirmation $c) => $c->report_id,
                ReportConfirmation::where("user_id = ? AND report_id IN ({$marks})", [$user->id, ...$openIds]),
            );
        }

        return view('student.room', [
            'room' => $room,
            'viaQr' => $viaQr,
            'history' => $history,
            'confirmedIds' => $confirmedIds,
            'user' => $user,
        ]);
    }
}
