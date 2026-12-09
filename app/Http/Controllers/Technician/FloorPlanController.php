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
        $gedungParam = $request->query('gedung');
        $allBuildings = $gedungParam === 'semua' || (! $request->filled('gedung') && ! $requestedRoom);
        $buildingId = $request->integer('gedung') ?: $requestedRoom?->building_id;
        $building = ! $allBuildings
            ? ($buildings->firstWhere('id', $buildingId)
                ?? $buildings->firstWhere('code', 'C')
                ?? $buildings->first())
            : null;

        $floorsQuery = Room::query();
        if (! $allBuildings && $building) {
            $floorsQuery->where('building_id', $building->id);
        }
        $floors = $buildings->isNotEmpty()
            ? $floorsQuery->select('floor')
                ->distinct()
                ->orderByRaw('CASE WHEN floor IS NULL THEN 999 ELSE floor END ASC')
                ->pluck('floor')
                ->values()
            : collect();

        if ($allBuildings && $buildings->isNotEmpty()) {
            foreach ([1, 2] as $stdFloor) {
                if (! $floors->contains($stdFloor) && is_file(resource_path("floorplans/denah_{$stdFloor}.png"))) {
                    $floors->push($stdFloor);
                }
            }
            $floors = $floors->sortBy(fn ($f) => $f === null ? 999 : $f)->values();
        }

        $lantaiParam = $request->query('lantai');
        if ($lantaiParam === 'none' && $floors->contains(fn ($f) => $f === null)) {
            $selectedFloor = null;
        } elseif ($lantaiParam !== null && $lantaiParam !== '' && is_numeric($lantaiParam) && $floors->contains((int) $lantaiParam)) {
            $selectedFloor = (int) $lantaiParam;
        } elseif ($requestedRoom && ($allBuildings || ($building && $requestedRoom->building_id === $building->id)) && $floors->contains($requestedRoom->floor)) {
            $selectedFloor = $requestedRoom->floor;
        } elseif ($floors->contains(2)) {
            $selectedFloor = 2;
        } else {
            $selectedFloor = $floors->first();
        }

        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $rooms = $buildings->isNotEmpty()
            ? Room::when(! $allBuildings && $building, fn ($q) => $q->where('building_id', $building->id))
                ->when(
                    $selectedFloor === null,
                    fn ($q) => $q->whereNull('floor'),
                    fn ($q) => $allBuildings && $selectedFloor === 1
                        ? $q->where(fn ($w) => $w->where('floor', 1)->orWhereNull('floor'))
                        : $q->where('floor', $selectedFloor)
                )
                ->when($search !== '', function ($q) use ($search) {
                    $like = '%'.$search.'%';
                    $q->where(fn ($w) => $w->where('code', 'like', $like)
                        ->orWhere('name', 'like', $like)
                        ->orWhere('qr_location_note', 'like', $like)
                        ->orWhereHas('building', fn ($b) => $b->where('name', 'like', $like)));
                })
                ->with(['openReports' => fn ($q) => $q->withCount('confirmations')->with('reporter')->orderByDesc('is_urgent')->oldest(), 'building'])
                ->orderBy('building_id')
                ->orderBy('code')
                ->get()
            : collect();

        $rooms = match ($statusFilter) {
            'mendesak' => $rooms->filter(fn (Room $r) => $r->conditionStatus() === 'mendesak')->values(),
            'aktif' => $rooms->filter(fn (Room $r) => $r->conditionStatus() === 'aktif')->values(),
            'normal' => $rooms->filter(fn (Room $r) => $r->conditionStatus() === 'normal')->values(),
            'belum_dipin' => $rooms->reject(fn (Room $r) => $r->hasPin())->values(),
            default => $rooms,
        };

        $pinnedRooms = $rooms->filter(fn (Room $r) => $r->hasPin())->values();
        $unpinnedRooms = $rooms->reject(fn (Room $r) => $r->hasPin())->values();

        $selected = ($requestedRoom ? $rooms->firstWhere('id', $requestedRoom->id) : null)
            ?? $pinnedRooms->first()
            ?? $rooms->first();

        $floorPlan = (! $allBuildings && $building)
            ? FloorPlan::where('building_id', $building->id)
                ->when($selectedFloor === null, fn ($q) => $q->whereNull('floor'), fn ($q) => $q->where('floor', $selectedFloor))
                ->first()
            : null;

        $imageUrl = $floorPlan
            ? route('technician.floorplans.image', $floorPlan)
            : (in_array($selectedFloor, [1, 2], true) && is_file(resource_path("floorplans/denah_{$selectedFloor}.png"))
                ? route('technician.floorplans.default-image', $selectedFloor)
                : null);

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
            'allBuildings' => $allBuildings,
            'floors' => $floors,
            'selectedFloor' => $selectedFloor,
            'rooms' => $rooms,
            'pinnedRooms' => $pinnedRooms,
            'unpinnedRooms' => $unpinnedRooms,
            'selected' => $selected,
            'floorPlan' => $floorPlan,
            'imageUrl' => $imageUrl,
            'search' => $search,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function image(FloorPlan $floorPlan)
    {
        return PhotoStore::response($floorPlan->image_path) ?? abort(404);
    }

    public function defaultImage(int $floor)
    {
        abort_unless(in_array($floor, [1, 2], true), 404);
        $path = resource_path("floorplans/denah_{$floor}.png");
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
