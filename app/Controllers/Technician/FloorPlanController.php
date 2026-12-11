<?php

namespace App\Controllers\Technician;

use App\Models\FloorPlan;
use App\Models\Report;
use App\Models\Room;
use App\Support\FloorPlanBrowser;
use App\Support\PhotoStore;
use App\Support\Request;

class FloorPlanController
{
    public function index(Request $request): string
    {
        $browser = new FloorPlanBrowser($request, false);
        $statusFilter = trim((string) $request->query('status', ''));

        [$pinnedRooms, $unpinnedRooms, $selected] = $browser->finish(fn (Room $r) => match ($statusFilter) {
            'mendesak', 'aktif', 'normal' => $r->conditionStatus() === $statusFilter,
            'belum_dipin' => ! $r->hasPin(),
            default => true,
        });

        $roomsWithOpen = 'id IN (SELECT room_id FROM reports WHERE '.Report::OPEN.')';

        return view('technician.floorplans', [
            'kpi' => [
                'total_rooms' => Room::count(),
                'total_buildings' => count($browser->buildings),
                'active_rooms' => Room::count($roomsWithOpen),
                'urgent_rooms' => Room::count('id IN (SELECT room_id FROM reports WHERE '.Report::OPEN.' AND is_urgent = 1)'),
                'pinned_rooms' => Room::count('qr_pin_x IS NOT NULL AND qr_pin_y IS NOT NULL'),
            ],
            'buildings' => $browser->buildings,
            'building' => $browser->building,
            'allBuildings' => $browser->allBuildings,
            'floors' => $browser->floors,
            'selectedFloor' => $browser->selectedFloor,
            'rooms' => $browser->rooms,
            'pinnedRooms' => $pinnedRooms,
            'unpinnedRooms' => $unpinnedRooms,
            'selected' => $selected,
            'floorPlan' => $browser->floorPlan,
            'imageUrl' => $browser->imageUrl('technician.'),
            'search' => $browser->search,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function image(Request $request, FloorPlan $floorPlan): never
    {
        PhotoStore::send($floorPlan->image_path);
    }

    public function defaultImage(Request $request, string $floor): never
    {
        FloorPlanBrowser::sendDefaultImage($floor);
    }
}
