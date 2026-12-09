<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\FloorPlan;
use App\Models\Room;
use App\Services\QrCode;
use App\Support\PhotoStore;
use Illuminate\Http\Request;

class FloorPlanController extends Controller
{
    public function index(Request $request)
    {
        $totalRooms = Room::count();
        $installedCount = Room::whereNotNull('qr_printed_at')->where('qr_needs_reprint', false)->count();
        $unprintedCount = Room::whereNull('qr_printed_at')->where('qr_needs_reprint', false)->count();
        $resetCount = Room::where('qr_needs_reprint', true)->count();
        $unpinnedCount = Room::where(fn ($q) => $q->whereNull('qr_pin_x')->orWhereNull('qr_pin_y'))->count();

        $buildings = Building::withCount('rooms')->orderBy('name')->get();
        $requestedRoom = $request->integer('ruang')
            ? Room::with('building')->find($request->integer('ruang'))
            : null;
        $gedungParam = $request->query('gedung');
        $allBuildings = $gedungParam === 'semua' || (! $request->filled('gedung') && ! $request->filled('ruang'));
        $building = ! $allBuildings
            ? ($buildings->firstWhere('id', $request->integer('gedung') ?: $requestedRoom?->building_id)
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
                ->with(['openReports', 'building'])
                ->orderBy('building_id')
                ->orderBy('code')
                ->get()
            : collect();

        $rooms = match ($statusFilter) {
            'terpasang' => $rooms->filter(fn (Room $r) => $r->qrPinStatus() === 'terpasang')->values(),
            'belum_cetak' => $rooms->filter(fn (Room $r) => $r->qrPinStatus() === 'belum_cetak')->values(),
            'reset' => $rooms->filter(fn (Room $r) => $r->qrPinStatus() === 'reset')->values(),
            'belum_dipin' => $rooms->reject(fn (Room $r) => $r->hasPin())->values(),
            default => $rooms,
        };

        $pinnedRooms = $rooms->filter(fn (Room $r) => $r->hasPin())->values();
        $unpinnedRooms = $rooms->reject(fn (Room $r) => $r->hasPin())->values();

        $selected = ($requestedRoom ? $rooms->firstWhere('id', $requestedRoom->id) : null)
            ?? $pinnedRooms->first()
            ?? $rooms->first();

        $selectedQr = $selected ? QrCode::svg($selected->scanUrl(), 180) : null;
        $roomQrs = $rooms->mapWithKeys(fn (Room $r) => [$r->id => QrCode::svg($r->scanUrl(), 180)]);

        $floorPlan = (! $allBuildings && $building)
            ? FloorPlan::where('building_id', $building->id)
                ->when($selectedFloor === null, fn ($q) => $q->whereNull('floor'), fn ($q) => $q->where('floor', $selectedFloor))
                ->first()
            : null;

        $imageUrl = $floorPlan
            ? route('admin.floorplans.image', $floorPlan)
            : (in_array($selectedFloor, [1, 2], true) && is_file(resource_path("floorplans/denah_{$selectedFloor}.png"))
                ? route('admin.floorplans.default-image', $selectedFloor)
                : null);

        $mode = $request->query('mode') === 'edit' ? 'edit' : 'view';

        return view('admin.floorplans', [
            'kpi' => [
                'total_rooms' => $totalRooms,
                'total_buildings' => $buildings->count(),
                'installed' => $installedCount,
                'installed_pct' => $totalRooms > 0 ? (int) round(($installedCount / $totalRooms) * 100) : 0,
                'unprinted' => $unprintedCount,
                'reset_needed' => $resetCount,
                'unpinned' => $unpinnedCount,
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
            'selectedQr' => $selectedQr,
            'roomQrs' => $roomQrs,
            'floorPlan' => $floorPlan,
            'imageUrl' => $imageUrl,
            'mode' => $mode,
            'search' => $search,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function uploadImage(Request $request)
    {
        $rawFloor = $request->input('floor');
        $request->merge(['floor' => ($rawFloor === 'none' || $rawFloor === '' || $rawFloor === null) ? null : (int) $rawFloor]);

        $data = $request->validateWithBag('floorplanUpload', [
            'building_id' => ['required', 'exists:buildings,id'],
            'floor' => ['nullable', 'integer', 'min:0', 'max:50'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'label' => ['nullable', 'string', 'max:100'],
        ], [
            'image.required' => 'Pilih file gambar denah lantai (PNG, JPG, atau WEBP).',
            'image.image' => 'File denah harus berupa gambar valid (PNG, JPG, atau WEBP).',
            'image.max' => 'Ukuran gambar denah maksimal 5 MB.',
        ]);

        $path = PhotoStore::store($request->file('image'), 'floorplans');
        $floor = $data['floor'] ?? null;

        $existing = FloorPlan::where('building_id', $data['building_id'])
            ->when($floor === null, fn ($q) => $q->whereNull('floor'), fn ($q) => $q->where('floor', $floor))
            ->first();

        if ($existing) {
            $existing->update([
                'image_path' => $path,
                'label' => ($data['label'] ?? null) ?: $existing->label,
            ]);
        } else {
            FloorPlan::create([
                'building_id' => $data['building_id'],
                'floor' => $floor,
                'image_path' => $path,
                'label' => $data['label'] ?? null,
            ]);
        }

        return redirect()->route('admin.floorplans.index', [
            'gedung' => $data['building_id'],
            'lantai' => $floor === null ? 'none' : $floor,
            'mode' => 'edit',
        ])->with('status', 'Gambar denah lantai berhasil disimpan.');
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

    public function savePin(Request $request, Room $room)
    {
        $data = $request->validateWithBag('pin', [
            'qr_pin_x' => ['required', 'numeric', 'min:0', 'max:100'],
            'qr_pin_y' => ['required', 'numeric', 'min:0', 'max:100'],
            'qr_location_note' => ['nullable', 'string', 'max:150'],
        ], [
            'qr_pin_x.required' => 'Tentukan koordinat X pin di denah.',
            'qr_pin_y.required' => 'Tentukan koordinat Y pin di denah.',
        ]);

        $room->forceFill([
            'qr_pin_x' => round((float) $data['qr_pin_x'], 2),
            'qr_pin_y' => round((float) $data['qr_pin_y'], 2),
            'qr_location_note' => $data['qr_location_note'] ?: null,
        ])->save();

        $gedungRedirect = $request->input('scope') === 'semua' ? 'semua' : $room->building_id;

        return redirect()->route('admin.floorplans.index', [
            'gedung' => $gedungRedirect,
            'lantai' => $room->floor === null ? 'none' : $room->floor,
            'ruang' => $room->id,
            'mode' => $request->boolean('stay_edit') ? 'edit' : 'view',
        ])->with('status', "Posisi pin QR ruangan {$room->code} berhasil disimpan.");
    }

    public function clearPin(Request $request, Room $room)
    {
        $room->forceFill([
            'qr_pin_x' => null,
            'qr_pin_y' => null,
            'qr_location_note' => null,
        ])->save();

        $gedungRedirect = $request->input('scope') === 'semua' ? 'semua' : $room->building_id;

        return redirect()->route('admin.floorplans.index', [
            'gedung' => $gedungRedirect,
            'lantai' => $room->floor === null ? 'none' : $room->floor,
            'ruang' => $room->id,
            'mode' => 'edit',
        ])->with('status', "Pin denah ruangan {$room->code} telah dihapus.");
    }

    public function resetToken(Request $request, Room $room)
    {
        $room->forceFill([
            'qr_token' => Room::newToken(),
            'qr_printed_at' => null,
            'qr_needs_reprint' => true,
        ])->save();

        $gedungRedirect = $request->input('scope') === 'semua' ? 'semua' : $room->building_id;

        return redirect()->route('admin.floorplans.index', [
            'gedung' => $gedungRedirect,
            'lantai' => $room->floor === null ? 'none' : $room->floor,
            'ruang' => $room->id,
        ])->with('status', "Token QR ruangan {$room->code} direset. Stiker lama tidak berlaku lagi; silakan cetak ulang stiker baru.");
    }
}
