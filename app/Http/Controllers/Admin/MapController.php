<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Http\Request;

class MapController extends Controller
{
    public function index(Request $request)
    {
        $floor = in_array((int) $request->query('lantai', 1), [1, 2])
            ? (int) $request->query('lantai', 1)
            : 1;

        $rooms = Room::with('building')
            ->orderBy('building_id')
            ->orderBy('code')
            ->get();

        // Ambil ruangan di lantai terpilih + ruangan yang floor-nya masih kosong (null) agar tetap bisa dipetakan
        $visibleRooms = $rooms->filter(
            fn ($room) => (int) $room->floor === $floor || is_null($room->floor)
        )->values();

        $stats = [
            'total' => $rooms->count(),
            'installed' => $rooms->where('qr_installed', true)->count(),
            'mapped' => $rooms->filter(fn ($r) => !is_null($r->map_x) && !is_null($r->map_y))->count(),
            'uninstalled' => $rooms->where('qr_installed', false)->count(),
        ];

        return view('admin.map', compact('floor', 'visibleRooms', 'stats'));
    }

    public function updatePin(Request $request, Room $room)
    {
        $validated = $request->validate([
            'floor' => ['required', 'integer', 'in:1,2'],
            'map_x' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'map_y' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'qr_installed' => ['nullable', 'boolean'],
            'qr_location_note' => ['nullable', 'string', 'max:255'],
        ]);

        $room->update([
            'floor' => $validated['floor'],
            'map_x' => $validated['map_x'] ?? $room->map_x,
            'map_y' => $validated['map_y'] ?? $room->map_y,
            'qr_installed' => $request->boolean('qr_installed'),
            'qr_location_note' => $validated['qr_location_note'] ?? null,
        ]);

        return back()->with('status', "Data denah & QR untuk {$room->name} berhasil disimpan.");
    }

    public function resetPin(Room $room)
    {
        $room->update([
            'map_x' => null,
            'map_y' => null,
        ]);

        return back()->with('status', "Titik pin denah untuk {$room->name} dihapus.");
    }
}