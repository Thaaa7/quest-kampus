<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\FloorPlan;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FloorPlanTest extends TestCase
{
    use RefreshDatabase;

    private Building $building;

    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->building = Building::create(['code' => 'C', 'name' => 'Gedung C']);
        $this->room = Room::create([
            'building_id' => $this->building->id,
            'code' => 'FTK.C.2.03.L',
            'name' => 'Lab Komputer Dasar',
            'floor' => 2,
        ]);
    }

    public function test_denah_allows_admin_and_readonly_technician_while_blocking_students(): void
    {
        $student = User::factory()->create();
        $tech = User::factory()->technician()->create();
        $admin = User::factory()->admin()->create();

        $floorPlan = FloorPlan::create([
            'building_id' => $this->building->id,
            'floor' => 2,
            'image_path' => 'floorplans/sample.png',
            'label' => 'Denah Gedung C Lt 2',
        ]);

        // Guest diarahkan ke halaman masuk.
        $this->get(route('admin.floorplans.index'))->assertRedirect(route('login'));
        $this->get(route('technician.floorplans.index'))->assertRedirect(route('login'));

        // Pelapor (mahasiswa/dosen) ditolak 403 di seluruh endpoint Denah Admin maupun Teknisi.
        $this->actingAs($student)->get(route('admin.floorplans.index'))->assertForbidden();
        $this->post(route('admin.floorplans.upload'), [])->assertForbidden();
        $this->get(route('admin.floorplans.image', $floorPlan))->assertForbidden();
        $this->post(route('admin.floorplans.pin.save', $this->room), ['qr_pin_x' => 40, 'qr_pin_y' => 50])->assertForbidden();
        $this->delete(route('admin.floorplans.pin.clear', $this->room))->assertForbidden();
        $this->post(route('admin.floorplans.reset-token', $this->room))->assertForbidden();
        $this->get(route('technician.floorplans.index'))->assertForbidden();
        $this->get(route('technician.floorplans.image', $floorPlan))->assertForbidden();

        // Teknisi diizinkan melihat denah (read-only), tetapi tetap ditolak 403 di seluruh aksi Admin.
        $this->actingAs($tech)->get(route('technician.floorplans.index'))
            ->assertOk()
            ->assertSee('Denah Ruangan')
            ->assertSee($this->room->code)
            ->assertDontSee('Mode Edit Pin');
        $this->get(route('technician.floorplans.index', ['ruang' => $this->room->id]))
            ->assertOk()
            ->assertSee($this->room->name);
        $this->get(route('admin.floorplans.index'))->assertForbidden();
        $this->post(route('admin.floorplans.upload'), [])->assertForbidden();
        $this->get(route('admin.floorplans.image', $floorPlan))->assertForbidden();
        $this->post(route('admin.floorplans.pin.save', $this->room), ['qr_pin_x' => 40, 'qr_pin_y' => 50])->assertForbidden();
        $this->delete(route('admin.floorplans.pin.clear', $this->room))->assertForbidden();
        $this->post(route('admin.floorplans.reset-token', $this->room))->assertForbidden();

        // Dashboard Pelapor dan halaman gedung tidak pernah menampilkan tautan Denah.
        $this->actingAs($student)->get(route('beranda'))->assertOk()
            ->assertDontSee(route('admin.floorplans.index'), false)
            ->assertDontSee(route('technician.floorplans.index'), false);
        $this->actingAs($student)->get(route('buildings.show', $this->building))->assertOk()
            ->assertDontSee(route('admin.floorplans.index'), false)
            ->assertDontSee(route('technician.floorplans.index'), false);

        // Admin dapat membuka Denah QR penuh.
        $this->actingAs($admin)->get(route('admin.floorplans.index'))
            ->assertOk()
            ->assertSee('Denah Penempatan QR Ruangan')
            ->assertSee($this->room->code);
    }

    public function test_default_floorplan_images_from_ftk_are_protected_by_role(): void
    {
        $student = User::factory()->create();
        $tech = User::factory()->technician()->create();
        $admin = User::factory()->admin()->create();

        // Guest & Pelapor ditolak.
        $this->get(route('admin.floorplans.default-image', 1))->assertRedirect(route('login'));
        $this->get(route('technician.floorplans.default-image', 2))->assertRedirect(route('login'));

        $this->actingAs($student)->get(route('admin.floorplans.default-image', 1))->assertForbidden();
        $this->actingAs($student)->get(route('technician.floorplans.default-image', 2))->assertForbidden();

        // Teknisi dapat mengakses gambar denah bawaan Lantai 1 & 2, namun ditolak di rute Admin.
        $this->actingAs($tech)->get(route('admin.floorplans.default-image', 1))->assertForbidden();
        $this->actingAs($tech)->get(route('technician.floorplans.default-image', 1))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $this->actingAs($tech)->get(route('technician.floorplans.default-image', 2))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $this->actingAs($tech)->get(route('technician.floorplans.index', ['gedung' => 'semua', 'lantai' => 2]))
            ->assertOk()
            ->assertSee('Semua Gedung (FTK)')
            ->assertSee(route('technician.floorplans.default-image', 2), false)
            ->assertSee($this->room->code);

        // Admin dapat mengakses gambar denah bawaan Lantai 1 & 2, namun ditolak di rute Teknisi.
        $this->actingAs($admin)->get(route('technician.floorplans.default-image', 2))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.floorplans.default-image', 1))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $this->actingAs($admin)->get(route('admin.floorplans.default-image', 2))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $this->actingAs($admin)->get(route('admin.floorplans.index', ['gedung' => 'semua', 'lantai' => 2]))
            ->assertOk()
            ->assertSee('Semua Gedung (FTK)')
            ->assertSee(route('admin.floorplans.default-image', 2), false)
            ->assertSee($this->room->code);
    }

    public function test_admin_can_save_update_and_clear_room_qr_pin(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        // Simpan pin & catatan lokasi fisik.
        $this->post(route('admin.floorplans.pin.save', $this->room), [
            'qr_pin_x' => 72.5,
            'qr_pin_y' => 35.2,
            'qr_location_note' => 'Kusen pintu kiri (140 cm)',
        ])->assertRedirect();

        $this->room->refresh();
        $this->assertTrue($this->room->hasPin());
        $this->assertSame(72.5, $this->room->qr_pin_x);
        $this->assertSame(35.2, $this->room->qr_pin_y);
        $this->assertSame('Kusen pintu kiri (140 cm)', $this->room->qr_location_note);

        // Mode edit tampil dengan pin aktif.
        $this->get(route('admin.floorplans.index', ['gedung' => $this->building->id, 'lantai' => 2, 'mode' => 'edit']))
            ->assertOk()
            ->assertSee('Mode Edit Pin Aktif');

        // Hapus pin.
        $this->delete(route('admin.floorplans.pin.clear', $this->room))->assertRedirect();
        $this->room->refresh();
        $this->assertFalse($this->room->hasPin());
        $this->assertNull($this->room->qr_location_note);

        // Simpan pin dengan scope=semua & stay_edit=1 mempertahankan cakupan Semua Gedung & mode edit.
        $this->post(route('admin.floorplans.pin.save', $this->room), [
            'qr_pin_x' => 23.9,
            'qr_pin_y' => 37.8,
            'qr_location_note' => 'Kusen pintu lab',
            'scope' => 'semua',
            'stay_edit' => '1',
        ])->assertRedirect(route('admin.floorplans.index', [
            'gedung' => 'semua',
            'lantai' => 2,
            'ruang' => $this->room->id,
            'mode' => 'edit',
        ]));
    }

    public function test_admin_can_upload_and_view_floor_plan_image_in_disk_and_database_modes(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        // Mode disk lokal.
        $this->post(route('admin.floorplans.upload'), [
            'building_id' => $this->building->id,
            'floor' => 2,
            'label' => 'Denah Resmi Lt. 2',
            'image' => UploadedFile::fake()->image('denah-lt2.png', 1200, 800),
        ])->assertRedirect();

        $plan = FloorPlan::firstOrFail();
        Storage::disk('local')->assertExists($plan->image_path);
        $this->get(route('admin.floorplans.image', $plan))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        // Teknisi juga dapat melihat gambar denah lantai secara read-only melalui route teknisi.
        $tech = User::factory()->technician()->create();
        $this->actingAs($tech)->get(route('technician.floorplans.image', $plan))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $this->actingAs($admin);

        // Mode database (untuk ephemeral hosting seperti Render).
        config(['laporfasilitas.photo_store' => 'database']);
        $this->post(route('admin.floorplans.upload'), [
            'building_id' => $this->building->id,
            'floor' => 2,
            'image' => UploadedFile::fake()->image('denah-lt2-v2.jpg', 1200, 800),
        ])->assertRedirect();

        $plan->refresh();
        $this->assertDatabaseHas('photos', ['path' => $plan->image_path, 'mime' => 'image/jpeg']);
        $this->get(route('admin.floorplans.image', $plan))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_admin_can_reset_qr_token_from_denah_and_print_clears_reprint_flag(): void
    {
        $admin = User::factory()->admin()->create();
        $this->room->forceFill(['qr_printed_at' => now()->subDays(5), 'qr_needs_reprint' => false])->save();
        $oldToken = $this->room->qr_token;

        $this->actingAs($admin)->post(route('admin.floorplans.reset-token', $this->room))->assertRedirect();

        $this->room->refresh();
        $this->assertNotSame($oldToken, $this->room->qr_token);
        $this->assertNull($this->room->qr_printed_at);
        $this->assertTrue($this->room->qr_needs_reprint);
        $this->assertSame('Reset QR', $this->room->qrPinLabel());

        // Mencetak ulang stiker QR menghilangkan flag qr_needs_reprint dan mengembalikan status Terpasang.
        $this->post(route('admin.rooms.print'), ['rooms' => [$this->room->id]])->assertOk();
        $this->room->refresh();
        $this->assertNotNull($this->room->qr_printed_at);
        $this->assertFalse($this->room->qr_needs_reprint);
        $this->assertSame('QR Terpasang', $this->room->qrPinLabel());
    }
}
