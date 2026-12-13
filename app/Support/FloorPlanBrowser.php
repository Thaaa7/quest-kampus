<?php

namespace App\Support;

use App\Models\Building;
use App\Models\FloorPlan;
use App\Models\Room;

/**
 * Logika bersama halaman denah (admin dan teknisi): pilih gedung, lantai,
 * cari ruangan, lalu tentukan gambar denah yang ditampilkan.
 */
class FloorPlanBrowser
{
    public array $buildings;

    public ?Building $building = null;

    public bool $allBuildings;

    public array $floors = [];

    public ?int $selectedFloor = null;

    /** @var Room[] */
    public array $rooms = [];

    public ?Room $requestedRoom;

    public ?FloorPlan $floorPlan = null;

    public string $search;

    public function __construct(Request $request, bool $roomParamSelectsBuilding)
    {
        $this->buildings = Building::withRoomsCount();
        $this->requestedRoom = $request->integer('ruang') ? Room::find($request->integer('ruang')) : null;

        $gedung = $request->query('gedung');
        $this->allBuildings = $gedung === 'semua'
            || (! $request->filled('gedung') && ($roomParamSelectsBuilding ? ! $request->filled('ruang') : ! $this->requestedRoom));

        if (! $this->allBuildings) {
            $wanted = $request->integer('gedung') ?: $this->requestedRoom?->building_id;
            $this->building = $this->firstBuilding(fn (Building $b) => $b->id === $wanted)
                ?? $this->firstBuilding(fn (Building $b) => $b->code === 'C')
                ?? ($this->buildings[0] ?? null);
        }

        if ($this->buildings) {
            $sql = 'SELECT floor FROM rooms'.($this->building ? ' WHERE building_id = ?' : '').' GROUP BY floor ORDER BY CASE WHEN floor IS NULL THEN 999 ELSE floor END';
            $stmt = db()->prepare($sql);
            $stmt->execute($this->building ? [$this->building->id] : []);
            $this->floors = array_map(fn ($f) => $f === null ? null : (int) $f, $stmt->fetchAll(\PDO::FETCH_COLUMN));
        }

        if ($this->allBuildings && $this->buildings) {
            foreach ([1, 2] as $stdFloor) {
                if (! in_array($stdFloor, $this->floors, true) && is_file(resource_path("floorplans/denah_{$stdFloor}.png"))) {
                    $this->floors[] = $stdFloor;
                }
            }
            usort($this->floors, fn ($a, $b) => ($a ?? 999) <=> ($b ?? 999));
        }

        $this->selectedFloor = $this->pickFloor($request->query('lantai'));
        $this->search = trim((string) $request->query('q', ''));
        $this->rooms = $this->loadRooms();

        if (! $this->allBuildings && $this->building) {
            $this->floorPlan = FloorPlan::forFloor($this->building->id, $this->selectedFloor);
        }
    }

    private function firstBuilding(callable $fn): ?Building
    {
        foreach ($this->buildings as $b) {
            if ($fn($b)) {
                return $b;
            }
        }

        return null;
    }

    private function pickFloor(mixed $param): ?int
    {
        $has = fn ($f) => in_array($f, $this->floors, true);
        $room = $this->requestedRoom;

        return match (true) {
            $param === 'none' && $has(null) => null,
            $param !== null && $param !== '' && is_numeric($param) && $has((int) $param) => (int) $param,
            $room && ($this->allBuildings || ($this->building && $room->building_id === $this->building->id)) && $has($room->floor) => $room->floor,
            $has(2) => 2,
            default => $this->floors[0] ?? null,
        };
    }

    /** @return Room[] */
    private function loadRooms(): array
    {
        if (! $this->buildings) {
            return [];
        }

        $where = [];
        $params = [];
        if (! $this->allBuildings && $this->building) {
            $where[] = 'rooms.building_id = ?';
            $params[] = $this->building->id;
        }
        if ($this->selectedFloor === null) {
            $where[] = 'rooms.floor IS NULL';
        } elseif ($this->allBuildings && $this->selectedFloor === 1) {
            $where[] = '(rooms.floor = 1 OR rooms.floor IS NULL)';
        } else {
            $where[] = 'rooms.floor = ?';
            $params[] = $this->selectedFloor;
        }
        if ($this->search !== '') {
            $like = '%'.$this->search.'%';
            $l = like();
            $where[] = "(rooms.code {$l} ? OR rooms.name {$l} ? OR rooms.qr_location_note {$l} ? OR rooms.building_id IN (SELECT id FROM buildings WHERE name {$l} ?))";
            array_push($params, $like, $like, $like, $like);
        }

        return Room::where(implode(' AND ', $where).' ORDER BY rooms.building_id, rooms.code', $params);
    }

    /** Terapkan filter status, lalu bagi ruangan berpin / tanpa pin dan tentukan ruangan terpilih. */
    public function finish(callable $statusFilter): array
    {
        $this->rooms = array_values(array_filter($this->rooms, $statusFilter));
        $pinned = array_values(array_filter($this->rooms, fn (Room $r) => $r->hasPin()));
        $unpinned = array_values(array_filter($this->rooms, fn (Room $r) => ! $r->hasPin()));

        $selected = null;
        if ($this->requestedRoom) {
            foreach ($this->rooms as $r) {
                if ($r->id === $this->requestedRoom->id) {
                    $selected = $r;
                }
            }
        }

        return [$pinned, $unpinned, $selected ?? $pinned[0] ?? $this->rooms[0] ?? null];
    }

    /** URL gambar denah: unggahan admin, atau denah bawaan lantai 1/2. */
    public function imageUrl(string $routePrefix): ?string
    {
        if ($this->floorPlan) {
            return route($routePrefix.'floorplans.image', $this->floorPlan);
        }
        if (in_array($this->selectedFloor, [1, 2], true) && is_file(resource_path("floorplans/denah_{$this->selectedFloor}.png"))) {
            return route($routePrefix.'floorplans.default-image', $this->selectedFloor);
        }

        return null;
    }

    /** Kirim gambar denah bawaan lalu berhenti. */
    public static function sendDefaultImage(string $floor): never
    {
        $path = resource_path("floorplans/denah_{$floor}.png");
        if (! in_array($floor, ['1', '2'], true) || ! is_file($path)) {
            abort(404);
        }
        header('Content-Type: image/png');
        header('Cache-Control: private, max-age=3600');
        header('Content-Length: '.filesize($path));
        readfile($path);
        exit;
    }
}
