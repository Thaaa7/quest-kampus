<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Room;
use App\Services\QrCode;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $buildings = Building::withCount('rooms')->orderBy('name')->get();
        $building = $buildings->firstWhere('id', $request->integer('gedung')) ?? $buildings->first();
        $search = trim((string) $request->query('q', ''));

        $rooms = $building
            ? $building->rooms()
                ->with(['openReports', 'building'])
                ->when($search !== '', function ($q) use ($search) {
                    $like = '%'.$search.'%';
                    $q->where(fn ($w) => $w->where('code', 'like', $like)->orWhere('name', 'like', $like));
                })
                ->orderBy('floor')
                ->orderBy('code')
                ->get()
            : collect();

        $preview = $rooms->firstWhere('id', $request->integer('ruang')) ?? $rooms->first();
        $roomQrs = $rooms->mapWithKeys(fn (Room $r) => [$r->id => QrCode::svg($r->scanUrl(), 200)]);

        return view('admin.rooms', [
            'buildings' => $buildings,
            'building' => $building,
            'rooms' => $rooms,
            'search' => $search,
            'preview' => $preview,
            'roomQrs' => $roomQrs,
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);
        $data = $request->validateWithBag('room', [
            'building_id' => ['required', 'exists:buildings,id'],
            'code' => ['required', 'string', 'max:20', 'unique:rooms,code'],
            'name' => ['required', 'string', 'max:100'],
            'floor' => ['nullable', 'integer', 'min:0', 'max:50'],
        ], ['code.unique' => 'Kode :input sudah dipakai ruangan lain.'], ['building_id' => 'gedung', 'code' => 'kode ruangan', 'name' => 'nama ruangan', 'floor' => 'lantai']);

        $room = Room::create($data);

        return redirect()->route('admin.rooms', ['gedung' => $room->building_id, 'ruang' => $room->id])
            ->with('status', "Ruangan {$room->code} ditambahkan. Cetak stiker QR sebelum dipasang.");
    }

    public function edit(Room $room)
    {
        return view('admin.room-edit', ['room' => $room, 'buildings' => Building::orderBy('name')->get()]);
    }

    public function update(Request $request, Room $room)
    {
        $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'building_id' => ['required', 'exists:buildings,id'],
            'code' => ['required', 'string', 'max:20', Rule::unique('rooms', 'code')->ignore($room->id)],
            'name' => ['required', 'string', 'max:100'],
            'floor' => ['nullable', 'integer', 'min:0', 'max:50'],
        ], ['code.unique' => 'Kode :input sudah dipakai ruangan lain.'], ['building_id' => 'gedung', 'code' => 'kode ruangan', 'name' => 'nama ruangan', 'floor' => 'lantai']);

        $room->fill($data);
        $message = "Ruangan {$room->code} diperbarui.";
        if ($request->boolean('reset_token')) {
            $room->qr_token = Room::newToken();
            $room->qr_printed_at = null;
            $room->qr_needs_reprint = true;
            $message .= ' Token QR lama dinonaktifkan, cetak ulang stiker QR.';
        }
        $room->save();

        return redirect()->route('admin.rooms', ['gedung' => $room->building_id, 'ruang' => $room->id])->with('status', $message);
    }

    public function print(Request $request)
    {
        $request->validate(
            ['rooms' => ['required', 'array', 'min:1'], 'rooms.*' => ['integer', 'exists:rooms,id']],
            ['rooms.required' => 'Pilih minimal satu ruangan untuk dicetak.']
        );

        $rooms = Room::with('building')->whereIn('id', $request->input('rooms'))->orderBy('code')->get();
        Room::whereIn('id', $rooms->pluck('id'))->update(['qr_printed_at' => now(), 'qr_needs_reprint' => false]);

        return view('admin.print', [
            'rooms' => $rooms,
            'qrs' => $rooms->mapWithKeys(fn (Room $r) => [$r->id => QrCode::svg($r->scanUrl(), 220)]),
            'back' => route('admin.rooms', ['gedung' => $rooms->first()->building_id]),
        ]);
    }
}
