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
        $building = $buildings->firstWhere('id', $request->integer('gedung'))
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
                ->with(['openReports', 'building'])
                ->orderBy('code')
                ->get()
            : collect();

        $pinnedRooms = $rooms->filter(fn (Room $r) => $r->hasPin())->values();
        $unpinnedRooms = $rooms->reject(fn (Room $r) => $r->hasPin())->values();

        $selected = $rooms->firstWhere('id', $request->integer('ruang'))
            ?? $pinnedRooms->first()
            ?? $rooms->first();

        $selectedQr = $selected ? QrCode::svg($selected->scanUrl(), 180) : null;

        $floorPlan = $building
            ? FloorPlan::where('building_id', $building->id)
                ->when($selectedFloor === null, fn ($q) => $q->whereNull('floor'), fn ($q) => $q->where('floor', $selectedFloor))
                ->first()
            : null;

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
            'floors' => $floors,
            'selectedFloor' => $selectedFloor,
            'rooms' => $rooms,
            'pinnedRooms' => $pinnedRooms,
            'unpinnedRooms' => $unpinnedRooms,
            'selected' => $selected,
            'selectedQr' => $selectedQr,
            'floorPlan' => $floorPlan,
            'mode' => $mode,
            'search' => $search,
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

        return redirect()->route('admin.floorplans.index', [
            'gedung' => $room->building_id,
            'lantai' => $room->floor === null ? 'none' : $room->floor,
            'ruang' => $room->id,
            'mode' => $request->boolean('stay_edit') ? 'edit' : 'view',
        ])->with('status', "Posisi pin QR ruangan {$room->code} berhasil disimpan.");
    }

    public function clearPin(Room $room)
    {
        $room->forceFill([
            'qr_pin_x' => null,
            'qr_pin_y' => null,
            'qr_location_note' => null,
        ])->save();

        return redirect()->route('admin.floorplans.index', [
            'gedung' => $room->building_id,
            'lantai' => $room->floor === null ? 'none' : $room->floor,
            'ruang' => $room->id,
            'mode' => 'edit',
        ])->with('status', "Pin denah ruangan {$room->code} telah dihapus.");
    }

    public function resetToken(Room $room)
    {
        $room->forceFill([
            'qr_token' => Room::newToken(),
            'qr_printed_at' => null,
            'qr_needs_reprint' => true,
        ])->save();

        return redirect()->route('admin.floorplans.index', [
            'gedung' => $room->building_id,
            'lantai' => $room->floor === null ? 'none' : $room->floor,
            'ruang' => $room->id,
        ])->with('status', "Token QR ruangan {$room->code} direset. Stiker lama tidak berlaku lagi; silakan cetak ulang stiker baru.");
    }
}
