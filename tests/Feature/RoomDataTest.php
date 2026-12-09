<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Report;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomDataTest extends TestCase
{
    use RefreshDatabase;

    private function runReplacement(): void
    {
        (require database_path('migrations/2026_12_01_000200_replace_demo_rooms_with_ftk_rooms.php'))->up();
    }

    public function test_demo_rooms_are_replaced_in_place_and_keep_their_reports_and_qr(): void
    {
        $gedungA = Building::create(['code' => 'A', 'name' => 'Gedung A']);
        $gedungC = Building::create(['code' => 'C', 'name' => 'Gedung C']);
        $perpus = Building::create(['code' => 'P', 'name' => 'Perpustakaan']);
        $lab = Room::create(['building_id' => $gedungC->id, 'code' => 'C-302', 'name' => 'Lab Komputer 302', 'floor' => 3]);
        $kelas = Room::create(['building_id' => $gedungA->id, 'code' => 'A-105', 'name' => 'Ruang Kuliah A-105', 'floor' => 1]);
        Room::create(['building_id' => $perpus->id, 'code' => 'P-201', 'name' => 'Perpustakaan Lt 2', 'floor' => 2]);
        $token = $lab->qr_token;
        $report = Report::create(['room_id' => $lab->id, 'reporter_id' => User::factory()->create()->id, 'category' => 'ac', 'description' => 'AC mati', 'photo_before' => 'x']);

        $this->runReplacement();

        $lab->refresh();
        $this->assertSame('FTK.C.2.03.L', $lab->code);
        $this->assertSame('Lab Komputer Dasar', $lab->name);
        $this->assertSame(2, $lab->floor);
        $this->assertSame($token, $lab->qr_token, 'Token QR ruangan lama harus tetap sama');
        $this->assertSame($lab->id, $report->fresh()->room_id);
        $this->assertSame('FTK.E.2.02', $kelas->fresh()->code);
        $this->assertSame(22, Room::count());
        $this->assertNull(Building::where('code', 'A')->first(), 'Gedung contoh yang kosong dihapus');
        $this->assertNull(Building::where('code', 'P')->first());
        $this->assertSame('Denpasar', Room::where('code', 'FTK.H.01')->first()->location());

        // Dijalankan ulang tidak mengubah apa pun.
        $this->runReplacement();
        $this->assertSame(22, Room::count());
    }

    public function test_replacement_leaves_a_database_without_demo_rooms_alone(): void
    {
        $building = Building::create(['code' => 'X', 'name' => 'Gedung X']);
        Room::create(['building_id' => $building->id, 'code' => 'X-1', 'name' => 'Ruang X', 'floor' => 1]);

        $this->runReplacement();

        $this->assertSame(['X-1'], Room::pluck('code')->all());
    }

    public function test_admin_can_save_a_room_without_a_floor(): void
    {
        $admin = User::factory()->create(['role' => User::ADMIN]);
        $building = Building::create(['code' => 'H', 'name' => 'Denpasar']);

        $this->actingAs($admin)->post(route('admin.rooms.store'), ['building_id' => $building->id, 'code' => 'ftk.h.04', 'name' => 'Ruang Baru', 'floor' => ''])
            ->assertRedirect();

        $room = Room::where('code', 'FTK.H.04')->firstOrFail();
        $this->assertNull($room->floor);
        $this->assertSame('Denpasar', $room->location());
    }
}
