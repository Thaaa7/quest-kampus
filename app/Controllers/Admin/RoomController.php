<?php

namespace App\Controllers\Admin;

use App\Models\Building;
use App\Models\Room;
use App\Services\QrCode;
use App\Support\Request;
use App\Support\Validator;

class RoomController
{
    private const ATTRIBUTES = ['building_id' => 'gedung', 'code' => 'kode ruangan', 'name' => 'nama ruangan', 'floor' => 'lantai'];

    private function rules(?int $ignoreId = null): array
    {
        return [
            'building_id' => ['required', 'exists:buildings,id'],
            'code' => ['required', 'string', 'max:20', ['unique', 'rooms', 'code', $ignoreId]],
            'name' => ['required', 'string', 'max:100'],
            'floor' => ['nullable', 'integer', 'min:0', 'max:50'],
        ];
    }

    public function index(Request $request): string
    {
        $buildings = Building::withRoomsCount();
        $building = null;
        foreach ($buildings as $b) {
            if ($b->id === $request->integer('gedung')) {
                $building = $b;
            }
        }
        $building ??= $buildings[0] ?? null;
        $search = trim((string) $request->query('q', ''));

        $rooms = [];
        if ($building) {
            $like = '%'.$search.'%';
            $rooms = $search === ''
                ? Room::where('building_id = ? ORDER BY floor, code', [$building->id])
                : Room::where('building_id = ? AND (code '.like().' ? OR name '.like().' ?) ORDER BY floor, code', [$building->id, $like, $like]);
        }

        $preview = null;
        $roomQrs = [];
        foreach ($rooms as $r) {
            $roomQrs[$r->id] = QrCode::svg($r->scanUrl(), 200);
            if ($r->id === $request->integer('ruang')) {
                $preview = $r;
            }
        }

        return view('admin.rooms', [
            'buildings' => $buildings,
            'building' => $building,
            'rooms' => $rooms,
            'search' => $search,
            'preview' => $preview ?? $rooms[0] ?? null,
            'roomQrs' => $roomQrs,
        ]);
    }

    public function store(Request $request): never
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = Validator::validate($this->rules(), ['code.unique' => 'Kode :input sudah dipakai ruangan lain.'], self::ATTRIBUTES, 'room');

        $room = Room::create($this->normalize($data));

        redirect(route('admin.rooms', ['gedung' => $room->building_id, 'ruang' => $room->id]), ['status' => "Ruangan {$room->code} ditambahkan. Cetak stiker QR sebelum dipasang."]);
    }

    public function edit(Request $request, Room $room): string
    {
        return view('admin.room-edit', ['room' => $room, 'buildings' => Building::all('name')]);
    }

    public function update(Request $request, Room $room): never
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = Validator::validate($this->rules($room->id), ['code.unique' => 'Kode :input sudah dipakai ruangan lain.'], self::ATTRIBUTES);

        $room->fill($this->normalize($data));
        $message = "Ruangan {$room->code} diperbarui.";
        if ($request->boolean('reset_token')) {
            $room->qr_token = Room::newToken();
            $room->qr_printed_at = null;
            $room->qr_needs_reprint = true;
            $message .= ' Token QR lama dinonaktifkan, cetak ulang stiker QR.';
        }
        $room->save();

        redirect(route('admin.rooms', ['gedung' => $room->building_id, 'ruang' => $room->id]), ['status' => $message]);
    }

    public function print(Request $request): string
    {
        $data = Validator::validate(
            ['rooms' => ['required', 'array', 'min:1', 'exists:rooms,id']],
            ['rooms.required' => 'Pilih minimal satu ruangan untuk dicetak.'],
        );

        $ids = array_map('intval', $data['rooms']);
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $rooms = Room::where("id IN ({$marks}) ORDER BY code", $ids);
        Room::execute("UPDATE rooms SET qr_printed_at = ?, qr_needs_reprint = 0 WHERE id IN ({$marks})", [now()->format('Y-m-d H:i:s'), ...$ids]);

        $qrs = [];
        foreach ($rooms as $r) {
            $qrs[$r->id] = QrCode::svg($r->scanUrl(), 220);
        }

        return view('admin.print', [
            'rooms' => $rooms,
            'qrs' => $qrs,
            'back' => route('admin.rooms', ['gedung' => $rooms[0]->building_id]),
        ]);
    }

    private function normalize(array $data): array
    {
        $data['building_id'] = (int) $data['building_id'];
        $data['floor'] = $data['floor'] === null ? null : (int) $data['floor'];

        return $data;
    }
}
