<?php

namespace App\Controllers\Admin;

use App\Models\FloorPlan;
use App\Models\Room;
use App\Services\QrCode;
use App\Support\FloorPlanBrowser;
use App\Support\PhotoStore;
use App\Support\Request;
use App\Support\Validator;

class FloorPlanController
{
    public function index(Request $request): string
    {
        $totalRooms = Room::count();
        $installedCount = Room::count('qr_printed_at IS NOT NULL AND qr_needs_reprint = 0');

        $browser = new FloorPlanBrowser($request, true);
        $statusFilter = trim((string) $request->query('status', ''));

        [$pinnedRooms, $unpinnedRooms, $selected] = $browser->finish(fn (Room $r) => match ($statusFilter) {
            'terpasang' => $r->qrPinStatus() === 'terpasang',
            'belum_cetak' => $r->qrPinStatus() === 'belum_dicetak',
            'reset' => $r->qrPinStatus() === 'reset',
            'belum_dipin' => ! $r->hasPin(),
            default => true,
        });

        $roomQrs = [];
        foreach ($browser->rooms as $r) {
            $roomQrs[$r->id] = QrCode::svg($r->scanUrl(), 180);
        }

        return view('admin.floorplans', [
            'kpi' => [
                'total_rooms' => $totalRooms,
                'total_buildings' => count($browser->buildings),
                'installed' => $installedCount,
                'installed_pct' => $totalRooms > 0 ? (int) round(($installedCount / $totalRooms) * 100) : 0,
                'unprinted' => Room::count('qr_printed_at IS NULL AND qr_needs_reprint = 0'),
                'reset_needed' => Room::count('qr_needs_reprint = 1'),
                'unpinned' => Room::count('qr_pin_x IS NULL OR qr_pin_y IS NULL'),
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
            'selectedQr' => $selected ? QrCode::svg($selected->scanUrl(), 180) : null,
            'roomQrs' => $roomQrs,
            'floorPlan' => $browser->floorPlan,
            'imageUrl' => $browser->imageUrl('admin.'),
            'mode' => $request->query('mode') === 'edit' ? 'edit' : 'view',
            'search' => $browser->search,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function uploadImage(Request $request): never
    {
        $rawFloor = $request->input('floor');
        $request->merge(['floor' => ($rawFloor === 'none' || $rawFloor === '' || $rawFloor === null) ? null : (int) $rawFloor]);

        $data = Validator::validate([
            'building_id' => ['required', 'exists:buildings,id'],
            'floor' => ['nullable', 'integer', 'min:0', 'max:50'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'label' => ['nullable', 'string', 'max:100'],
        ], [
            'image.required' => 'Pilih file gambar denah lantai (PNG, JPG, atau WEBP).',
            'image.image' => 'File denah harus berupa gambar valid (PNG, JPG, atau WEBP).',
            'image.mimes' => 'File denah harus berupa gambar valid (PNG, JPG, atau WEBP).',
            'image.max' => 'Ukuran gambar denah maksimal 5 MB.',
        ], [], 'floorplanUpload');

        $path = PhotoStore::store($request->file('image'), 'floorplans');
        $buildingId = (int) $data['building_id'];
        $floor = $data['floor'] === null ? null : (int) $data['floor'];

        $existing = FloorPlan::forFloor($buildingId, $floor);
        if ($existing) {
            $existing->update(['image_path' => $path, 'label' => $data['label'] ?: $existing->label]);
        } else {
            FloorPlan::create(['building_id' => $buildingId, 'floor' => $floor, 'image_path' => $path, 'label' => $data['label']]);
        }

        redirect(route('admin.floorplans.index', [
            'gedung' => $buildingId,
            'lantai' => $floor ?? 'none',
            'mode' => 'edit',
        ]), ['status' => 'Gambar denah lantai berhasil disimpan.']);
    }

    public function image(Request $request, FloorPlan $floorPlan): never
    {
        PhotoStore::send($floorPlan->image_path);
    }

    public function defaultImage(Request $request, string $floor): never
    {
        FloorPlanBrowser::sendDefaultImage($floor);
    }

    public function savePin(Request $request, Room $room): never
    {
        $data = Validator::validate([
            'qr_pin_x' => ['required', 'numeric', 'min:0', 'max:100'],
            'qr_pin_y' => ['required', 'numeric', 'min:0', 'max:100'],
            'qr_location_note' => ['nullable', 'string', 'max:150'],
        ], [
            'qr_pin_x.required' => 'Tentukan koordinat X pin di denah.',
            'qr_pin_y.required' => 'Tentukan koordinat Y pin di denah.',
        ], [], 'pin');

        $room->forceFill([
            'qr_pin_x' => round((float) $data['qr_pin_x'], 2),
            'qr_pin_y' => round((float) $data['qr_pin_y'], 2),
            'qr_location_note' => $data['qr_location_note'] ?: null,
        ])->save();

        redirect($this->back($request, $room, ['mode' => $request->boolean('stay_edit') ? 'edit' : 'view']), ['status' => "Posisi pin QR ruangan {$room->code} berhasil disimpan."]);
    }

    public function clearPin(Request $request, Room $room): never
    {
        $room->forceFill(['qr_pin_x' => null, 'qr_pin_y' => null, 'qr_location_note' => null])->save();

        redirect($this->back($request, $room, ['mode' => 'edit']), ['status' => "Pin denah ruangan {$room->code} telah dihapus."]);
    }

    public function resetToken(Request $request, Room $room): never
    {
        $room->forceFill(['qr_token' => Room::newToken(), 'qr_printed_at' => null, 'qr_needs_reprint' => true])->save();

        redirect($this->back($request, $room), ['status' => "Token QR ruangan {$room->code} direset. Stiker lama tidak berlaku lagi; silakan cetak ulang stiker baru."]);
    }

    private function back(Request $request, Room $room, array $extra = []): string
    {
        return route('admin.floorplans.index', [
            'gedung' => $request->input('scope') === 'semua' ? 'semua' : $room->building_id,
            'lantai' => $room->floor ?? 'none',
            'ruang' => $room->id,
        ] + $extra);
    }
}
