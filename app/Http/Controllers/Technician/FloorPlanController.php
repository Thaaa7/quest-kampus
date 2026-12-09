<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\FloorPlan;
use App\Models\Room;
use App\Support\PhotoStore;
use Illuminate\Http\Request;

class FloorPlanController extends Controller
{
    public function index(Request $request)
    {
        $requestedRoom = $request->integer('ruang')
            ? Room::with('building')->find($request->integer('ruang'))
            : null;

        $totalRooms = Room::count();
        $activeRoomsCount = Room::whereHas('openReports')->count();
        $urgentRoomsCount = Room::whereHas('openReports', fn ($q) => $q->where('is_urgent', true))->count();
        $pinnedCount = Room::whereNotNull('qr_pin_x')->whereNotNull('qr_pin_y')->count();

        $buildings = Building::withCount('rooms')->orderBy('name')->get();
        $buildingId = $request->integer('gedung') ?: $requestedRoom?->building_id;
        $building = $buildings->firstWhere('id', $buildingId)
            ?? $buildings->firstWhere('code', 'C')
            ?? $buildings->first();

        $floors = $building
            ? Room::where('building_id', $building->id)
                ->select('floor')
                ->distinct()
                ->orderByRaw('CASE WHEN floor IS NULL THEN 999 ELSE floor END ASC')
                ->pluck('floor')
                ->values()
            : collect();

        $lantaiParam = $request->query('lantai');
        if ($lantaiParam === 'none' && $floors->contains(fn ($f) => $f === null)) {
            $selectedFloor = null;
        } elseif ($lantaiParam !== null && $lantaiParam !== '' && is_numeric($lantaiParam) && $floors->contains((int) $lantaiParam)) {
            $selectedFloor = (int) $lantaiParam;
        } elseif ($requestedRoom && $building && $requestedRoom->building_id === $building->id && $floors->contains($requestedRoom->floor)) {
            $selectedFloor = $requestedRoom->floor;
        } elseif ($floors->contains(2)) {
            $selectedFloor = 2;
        } else {
            $selectedFloor = $floors->first();
        }

        $search = trim((string) $request->query('q', ''));
        $rooms = $building
            ? Room::where('building_id', $building->id)
                ->when($selectedFloor === null, fn ($q) => $q->whereNull('floor'), fn ($q) => $q->where('floor', $selectedFloor))
                ->when($search !== '', function ($q) use ($search) {
                    $like = '%'.$search.'%';
                    $q->where(fn ($w) => $w->where('code', 'like', $like)
                        ->orWhere('name', 'like', $like)
                        ->orWhere('qr_location_note', 'like', $like));
                })
                ->with(['openReports' => fn ($q) => $q->withCount('confirmations')->with('reporter')->orderByDesc('is_urgent')->oldest(), 'building'])
                ->orderBy('code')
                ->get()
            : collect();

        $pinnedRooms = $rooms->filter(fn (Room $r) => $r->hasPin())->values();
        $unpinnedRooms = $rooms->reject(fn (Room $r) => $r->hasPin())->values();

        $selected = ($requestedRoom ? $rooms->firstWhere('id', $requestedRoom->id) : null)
            ?? $pinnedRooms->first()
            ?? $rooms->first();

        $floorPlan = $building
            ? FloorPlan::where('building_id', $building->id)
                ->when($selectedFloor === null, fn ($q) => $q->whereNull('floor'), fn ($q) => $q->where('floor', $selectedFloor))
                ->first()
            : null;

        return view('technician.floorplans', [
            'kpi' => [
                'total_rooms' => $totalRooms,
                'total_buildings' => $buildings->count(),
                'active_rooms' => $activeRoomsCount,
                'urgent_rooms' => $urgentRoomsCount,
                'pinned_rooms' => $pinnedCount,
            ],
            'buildings' => $buildings,
            'building' => $building,
            'floors' => $floors,
            'selectedFloor' => $selectedFloor,
            'rooms' => $rooms,
            'pinnedRooms' => $pinnedRooms,
            'unpinnedRooms' => $unpinnedRooms,
            'selected' => $selected,
            'floorPlan' => $floorPlan,
            'search' => $search,
        ]);
    }

    public function image(FloorPlan $floorPlan)
    {
        return PhotoStore::response($floorPlan->image_path) ?? abort(404);
    }
}
