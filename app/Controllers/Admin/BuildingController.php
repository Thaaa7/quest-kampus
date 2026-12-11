<?php

namespace App\Controllers\Admin;

use App\Models\Building;
use App\Models\Room;
use App\Support\Request;
use App\Support\Validator;

class BuildingController
{
    public function index(Request $request): string
    {
        $buildings = Building::select(
            'SELECT b.*, (SELECT COUNT(*) FROM rooms r WHERE r.building_id = b.id) AS rooms_count,
                (SELECT COUNT(*) FROM reports rp JOIN rooms r ON r.id = rp.room_id
                 WHERE r.building_id = b.id AND rp.status IN (\'menunggu\', \'sedang_dikerjakan\')) AS open_reports_total
             FROM buildings b ORDER BY b.name'
        );

        return view('admin.buildings', ['buildings' => $buildings]);
    }

    private function rules(?int $ignoreId = null): array
    {
        return [
            'code' => ['required', 'string', 'max:10', ['unique', 'buildings', 'code', $ignoreId]],
            'name' => ['required', 'string', 'max:100'],
        ];
    }

    public function store(Request $request): never
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = Validator::validate($this->rules(), ['code.unique' => 'Kode gedung :input sudah dipakai.'], ['code' => 'kode gedung', 'name' => 'nama gedung'], 'building');

        $building = Building::create($data);

        if ($request->input('from') === 'rooms') {
            redirect(route('admin.rooms', ['gedung' => $building->id]), ['status' => "Gedung {$building->name} berhasil ditambahkan."]);
        }

        redirect(route('admin.buildings.index'), ['status' => "Gedung {$building->name} ({$building->code}) berhasil ditambahkan."]);
    }

    public function update(Request $request, Building $building): never
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = Validator::validate($this->rules($building->id), ['code.unique' => 'Kode gedung :input sudah dipakai.'], ['code' => 'kode', 'name' => 'nama']);

        $building->update($data);

        redirect(route('admin.buildings.index'), ['status' => "Data gedung {$building->name} diperbarui."]);
    }

    public function destroy(Request $request, Building $building): never
    {
        if (Room::exists('building_id = ?', [$building->id])) {
            redirect(route('admin.buildings.index'), ['error' => "Gedung {$building->name} tidak dapat dihapus karena masih memiliki ruangan terdaftar."]);
        }

        $name = $building->name;
        $building->delete();

        redirect(route('admin.buildings.index'), ['status' => "Gedung {$name} dihapus."]);
    }
}
