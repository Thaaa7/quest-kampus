<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BuildingController extends Controller
{
    public function index()
    {
        $buildings = Building::withCount('rooms')
            ->with(['rooms' => fn ($q) => $q->withCount(['reports as open_reports_count' => fn ($r) => $r->open()])])
            ->orderBy('name')
            ->get()
            ->map(function (Building $b) {
                $b->setAttribute('open_reports_total', $b->rooms->sum('open_reports_count'));

                return $b;
            });

        return view('admin.buildings', ['buildings' => $buildings]);
    }

    public function store(Request $request)
    {
        $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);
        $data = $request->validateWithBag('building', [
            'code' => ['required', 'string', 'max:10', 'unique:buildings,code'],
            'name' => ['required', 'string', 'max:100'],
        ], ['code.unique' => 'Kode gedung :input sudah dipakai.'], ['code' => 'kode gedung', 'name' => 'nama gedung']);

        $building = Building::create($data);

        if ($request->input('from') === 'rooms') {
            return redirect()->route('admin.rooms', ['gedung' => $building->id])->with('status', "Gedung {$building->name} berhasil ditambahkan.");
        }

        return redirect()->route('admin.buildings.index')->with('status', "Gedung {$building->name} ({$building->code}) berhasil ditambahkan.");
    }

    public function update(Request $request, Building $building)
    {
        $request->merge(['code' => Str::upper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique('buildings', 'code')->ignore($building->id)],
            'name' => ['required', 'string', 'max:100'],
        ], ['code.unique' => 'Kode gedung :input sudah dipakai.']);

        $building->update($data);

        return redirect()->route('admin.buildings.index')->with('status', "Data gedung {$building->name} diperbarui.");
    }

    public function destroy(Building $building)
    {
        if ($building->rooms()->exists()) {
            return redirect()->route('admin.buildings.index')
                ->with('error', "Gedung {$building->name} tidak dapat dihapus karena masih memiliki ruangan terdaftar.");
        }

        $name = $building->name;
        $building->delete();

        return redirect()->route('admin.buildings.index')->with('status', "Gedung {$name} dihapus.");
    }
}
