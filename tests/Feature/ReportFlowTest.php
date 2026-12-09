<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Certificate;
use App\Models\Report;
use App\Models\Room;
use App\Models\User;
use App\Services\CertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportFlowTest extends TestCase
{
    use RefreshDatabase;

    private Building $building;

    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->building = Building::create(['code' => 'C', 'name' => 'Gedung C']);
        $this->room = Room::create(['building_id' => $this->building->id, 'code' => 'FTK.C.2.03.L', 'name' => 'Lab Komputer Dasar', 'floor' => 2]);
    }

    private function photo(string $name = 'foto.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name, 800, 600);
    }

    private function scanAndConfirm(User $user, Report $report)
    {
        $this->actingAs($user)->get(route('room.show', $this->room->qr_token))->assertOk();

        return $this->post(route('reports.confirm', $report));
    }

    private function scanAndReport(User $user, string $category = 'ac', ?Room $room = null, string $desc = 'AC tidak menyala sejak pagi'): Report
    {
        $target = $room ?? $this->room;
        $this->actingAs($user)->get(route('room.show', $target->qr_token))->assertOk();
        $this->post(route('report.store', $target->qr_token), [
            'category' => $category,
            'description' => $desc,
            'photo' => $this->photo(),
        ])->assertRedirect();

        return Report::latest('id')->first();
    }

    public function test_login_redirects_each_role_and_blocks_inactive_users(): void
    {
        $student = User::factory()->create(['identifier' => '2210001', 'password' => 'rahasia123']);
        $this->post(route('login.attempt'), ['identifier' => '2210001', 'password' => 'salah'])
            ->assertSessionHasErrors('password');
        $this->post(route('login.attempt'), ['identifier' => '2210001', 'password' => 'rahasia123'])
            ->assertRedirect(route('beranda'));
        $this->post(route('logout'))->assertRedirect(route('login'));

        User::factory()->technician()->create(['identifier' => 'TKN001', 'password' => 'rahasia123']);
        $this->post(route('login.attempt'), ['identifier' => 'TKN001', 'password' => 'rahasia123'])
            ->assertRedirect(route('technician.queue'));
        $this->post(route('logout'));

        User::factory()->admin()->create(['identifier' => 'ADM001', 'password' => 'rahasia123']);
        $this->post(route('login.attempt'), ['identifier' => 'ADM001', 'password' => 'rahasia123'])
            ->assertRedirect(route('admin.stats'));
        $this->post(route('logout'));

        $inactive = User::factory()->inactive()->create(['identifier' => '2210999', 'password' => 'rahasia123']);
        $this->post(route('login.attempt'), ['identifier' => '2210999', 'password' => 'rahasia123'])
            ->assertSessionHasErrors('identifier');
        $this->assertGuest();

        // Akun aktif yang dinonaktifkan di tengah sesi langsung dikeluarkan oleh EnsureRole.
        $this->actingAs($inactive)->get(route('beranda'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_scanning_while_logged_out_returns_to_room_after_login(): void
    {
        User::factory()->create(['identifier' => '2210009', 'password' => 'rahasia123']);
        $roomUrl = route('room.show', $this->room->qr_token);

        $this->get($roomUrl)->assertRedirect(route('login'));
        $this->post(route('login.attempt'), ['identifier' => '2210009', 'password' => 'rahasia123'])
            ->assertRedirect($roomUrl);
        $this->get($roomUrl)->assertOk()->assertSee('FTK.C.2.03.L');
    }

    public function test_reporting_via_direct_dashboard_and_qr_both_work(): void
    {
        $student = User::factory()->create();

        // 1. Klik gedung dari dashboard -> buka daftar ruangan -> buka ruangan tanpa QR token.
        $this->actingAs($student)->get(route('beranda'))
            ->assertOk()
            ->assertSee(route('buildings.show', $this->building), false)
            ->assertSee(route('report.direct.create'), false)
            ->assertDontSee($this->room->qr_token);

        $this->get(route('buildings.show', $this->building))
            ->assertOk()
            ->assertSee($this->room->code)
            ->assertSee(route('rooms.show', $this->room), false)
            ->assertDontSee($this->room->qr_token);

        $this->get(route('rooms.show', $this->room))
            ->assertOk()
            ->assertSee($this->room->name)
            ->assertDontSee($this->room->qr_token);

        // 2. Pelaporan langsung lewat GET / POST /lapor tanpa scan QR.
        $this->get(route('report.direct.create', ['ruangan' => $this->room->id]))->assertOk();
        $this->post(route('report.direct.store'), ['category' => 'ac', 'description' => 'Rusak'])
            ->assertSessionHasErrors(['room_id', 'photo']);

        $this->post(route('report.direct.store'), [
            'room_id' => $this->room->id,
            'category' => 'ac',
            'description' => 'AC bocor dari dashboard',
            'photo' => $this->photo(),
        ])->assertRedirect();

        $directReport = Report::latest('id')->first();
        $this->assertMatchesRegularExpression('/^LP-\d{4}-\d{4}$/', $directReport->number);
        $this->assertSame(Report::MENUNGGU, $directReport->status);

        // 3. Jalur cepat QR ruangan tetap valid, sedangkan token palsu tetap 404.
        $this->get(route('room.show', 'token-palsu'))->assertNotFound();
        $this->get(route('report.create', $this->room->qr_token))->assertOk();
        $report = $this->scanAndReport($student, 'listrik', null, 'Lampu berkedip');
        $this->assertSame(Report::MENUNGGU, $report->status);
        Storage::disk('local')->assertExists($report->photo_before);
        $this->get(route('reports.show', $report))->assertOk()->assertSee('Laporan terkirim');
    }

    public function test_duplicate_report_redirects_to_confirm_unless_forced(): void
    {
        $report = $this->scanAndReport(User::factory()->create());
        $other = User::factory()->create();
        $this->actingAs($other)->get(route('room.show', $this->room->qr_token))->assertOk();

        $this->post(route('report.store', $this->room->qr_token), [
            'category' => 'ac',
            'description' => 'AC mati lagi',
            'photo' => $this->photo(),
        ])->assertRedirect(route('reports.confirm.show', $report));
        $this->assertSame(1, Report::count());

        $this->post(route('report.store', $this->room->qr_token), [
            'category' => 'ac',
            'description' => 'Unit AC belakang bocor',
            'photo' => $this->photo(),
            'force_new' => 'ac',
        ])->assertRedirect();
        $this->assertSame(2, Report::count());
    }

    public function test_ten_confirmations_within_hour_escalate_to_urgent_even_without_qr(): void
    {
        $reporter = User::factory()->create();
        $report = $this->scanAndReport($reporter);
        $this->scanAndConfirm($reporter, $report)->assertSessionHas('error');

        // Pelapor lain dapat mengonfirmasi langsung dari dashboard tanpa harus scan QR lebih dulu.
        $remote = User::factory()->create();
        $this->flushSession();
        $this->actingAs($remote)->get(route('reports.confirm.show', $report))
            ->assertOk()
            ->assertSee('Konfirmasi Masalah Ini')
            ->assertDontSee($this->room->qr_token);
        $this->post(route('reports.confirm', $report))->assertRedirect(route('reports.confirm.show', $report));
        $this->assertSame(1, $report->confirmations()->count());

        $supporters = User::factory()->count(9)->create();
        foreach ($supporters->take(8) as $member) {
            $this->actingAs($member)->post(route('reports.confirm', $report))->assertRedirect(route('reports.confirm.show', $report));
        }
        $this->assertFalse($report->fresh()->is_urgent);

        $this->actingAs($supporters->last())->post(route('reports.confirm', $report))->assertSessionHas('status');
        $report->refresh();
        $this->assertTrue($report->is_urgent);
        $this->assertNotNull($report->urgent_at);
        $this->assertSame('Mendesak', $this->room->fresh()->conditionLabel());

        // Konfirmasi ganda tetap idempoten.
        $this->actingAs($supporters->last())->post(route('reports.confirm', $report));
        $this->assertSame(10, $report->confirmations()->count());
    }

    public function test_all_reports_and_beranda_never_expose_qr_token_and_hide_rejected(): void
    {
        $student = User::factory()->create();
        $tech = User::factory()->technician()->create();
        $openReport = $this->scanAndReport($student, 'ac', null, 'AC panas sekali');
        $rejectedReport = $this->scanAndReport($student, 'listrik', null, 'Lampu fiktif');

        $this->actingAs($tech)->post(route('technician.reject', $rejectedReport), [
            'reason' => 'Laporan palsu atau tidak relevan',
        ]);

        $this->actingAs($student)->get(route('beranda'))
            ->assertOk()
            ->assertSee('AC panas sekali')
            ->assertDontSee('#'.$openReport->number)
            ->assertDontSeeText($openReport->number)
            ->assertSee('Gedung C')
            ->assertDontSee($this->room->qr_token);

        $this->actingAs($student)->get(route('reports.index'))
            ->assertOk()
            ->assertSee('AC panas sekali')
            ->assertDontSee('Lampu fiktif')
            ->assertDontSee('#'.$openReport->number)
            ->assertDontSeeText($openReport->number)
            ->assertDontSee($rejectedReport->number)
            ->assertDontSee($this->room->qr_token);

        $this->actingAs($student)->get(route('my-reports', ['tab' => 'ditolak']))
            ->assertOk()
            ->assertSee('Lampu fiktif')
            ->assertDontSee('#'.$rejectedReport->number)
            ->assertDontSeeText($rejectedReport->number)
            ->assertSee('Laporan palsu atau tidak relevan');

        $this->actingAs($student)->get(route('reports.show', $openReport))
            ->assertOk()
            ->assertSee('AC panas sekali')
            ->assertDontSee('#'.$openReport->number)
            ->assertDontSeeText($openReport->number);

        $this->actingAs($tech)->get(route('reports.show', $openReport))
            ->assertOk()
            ->assertSee('#'.$openReport->number);
    }

    public function test_technician_starts_resolves_with_after_photo_and_can_reject_bodong_directly(): void
    {
        $reporter = User::factory()->create();
        $validReport = $this->scanAndReport($reporter, 'ac', null, 'AC bocor');
        $bodongReport = $this->scanAndReport($reporter, 'furnitur', null, 'Meja hilang');

        $tech = User::factory()->technician()->create();
        $this->actingAs($tech)->get(route('technician.queue'))->assertOk()->assertSee($validReport->number);

        // Tidak bisa diselesaikan sebelum Mulai Kerjakan.
        $this->post(route('technician.resolve', $validReport), ['photo_after' => $this->photo()])
            ->assertSessionHas('error');

        $this->post(route('technician.start', $validReport))->assertRedirect(route('technician.ticket', $validReport));
        $this->post(route('technician.resolve', $validReport), [])->assertSessionHasErrors('photo_after');
        $this->post(route('technician.resolve', $validReport), [
            'photo_after' => $this->photo('after.jpg'),
            'technician_note' => 'Kapasitor AC diganti',
        ])->assertSessionHas('resolved', true);

        $validReport->refresh();
        $this->assertSame(Report::SELESAI, $validReport->status);
        $this->assertNotNull($validReport->photo_after);

        // Teknisi langsung menutup laporan bodong tanpa persetujuan admin.
        $this->post(route('technician.reject', $bodongReport), [
            'reason' => 'Kerusakan tidak ditemukan di lokasi',
            'technician_note' => 'Meja lengkap dan baik',
            'photo_rejection' => $this->photo('cek.jpg'),
        ])->assertRedirect(route('technician.queue', ['tab' => Report::DITOLAK]));

        $bodongReport->refresh();
        $this->assertSame(Report::DITOLAK, $bodongReport->status);
        $this->assertSame($tech->id, $bodongReport->rejected_by);
        $this->assertNotNull($bodongReport->photo_rejection);
        $this->assertSame(1, $reporter->fresh()->validReportsCount());
        $this->assertSame('Normal', $this->room->fresh()->conditionLabel());
    }

    public function test_certificate_requires_valid_resolved_reports_generates_pdf_and_verifies_publicly(): void
    {
        $student = User::factory()->create(['name' => 'Mahasiswa Uji']);
        $tech = User::factory()->technician()->create();

        // Buat 4 laporan selesai + 1 laporan ditolak -> belum cukup (butuh 5 valid).
        for ($i = 0; $i < 4; $i++) {
            $r = $this->scanAndReport($student, 'ac', null, "Laporan valid {$i}");
            $r->forceFill(['status' => Report::SELESAI, 'technician_id' => $tech->id, 'resolved_at' => now()])->save();
        }
        $rej = $this->scanAndReport($student, 'lainnya', null, 'Laporan bodong');
        $rej->forceFill(['status' => Report::DITOLAK, 'rejected_by' => $tech->id, 'rejected_at' => now(), 'reject_reason' => 'Laporan palsu atau tidak relevan'])->save();

        $this->actingAs($student)->post(route('certificate.claim', 'madya'))->assertSessionHas('error');

        // Tambah 1 laporan selesai ke-5 -> memenuhi syarat Madya (5 valid), belum Utama (15 valid).
        $fifth = $this->scanAndReport($student, 'listrik', null, 'Lampu mati');
        $fifth->forceFill(['status' => Report::SELESAI, 'technician_id' => $tech->id, 'resolved_at' => now()])->save();

        $this->actingAs($student)->post(route('certificate.claim', 'utama'))->assertSessionHas('error');
        $this->actingAs($student)->post(route('certificate.claim', 'madya'))->assertSessionHas('status');

        $certificate = Certificate::firstOrFail();
        $this->assertMatchesRegularExpression('/^LFK-M-\d{4}-\d{6}$/', $certificate->serial);
        $this->assertSame(5, $certificate->valid_reports);

        $pdf = $this->get(route('certificate.pdf', $certificate));
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        // Pelapor lain dilarang mengunduh PDF sertifikat orang lain.
        $other = User::factory()->create();
        $this->actingAs($other)->get(route('certificate.pdf', $certificate))->assertForbidden();

        // Verifikasi publik oleh BEM tanpa login.
        $this->post(route('logout'));
        $this->get(route('verify.show', strtolower($certificate->serial)))
            ->assertOk()
            ->assertSee('Sertifikat sah')
            ->assertSee('Mahasiswa Uji')
            ->assertDontSee('Tier')
            ->assertDontSee('XP');
        $this->get(route('verify.show', 'LFK-M-2026-999999'))->assertOk()->assertSee('Tidak terdaftar');
        $this->get(route('verify', ['seri' => $certificate->serial]))->assertRedirect(route('verify.show', $certificate->serial));

        // 10 laporan selesai tambahan lagi -> genap 15 -> berhak klaim Utama.
        for ($i = 0; $i < 10; $i++) {
            $r = $this->scanAndReport($student, 'pintu', null, "Laporan tambahan {$i}");
            $r->forceFill(['status' => Report::SELESAI, 'technician_id' => $tech->id, 'resolved_at' => now()])->save();
        }
        $utama = app(CertificateService::class)->claim($student->fresh(), 'utama');
        $this->assertMatchesRegularExpression('/^LFK-U-\d{4}-\d{6}$/', $utama->serial);
    }

    public function test_admin_manages_users_buildings_rooms_qr_and_audits_reports(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        // Manajemen Akun: buat akun baru, ubah & reset sandi, nonaktifkan, cegah nonaktif diri sendiri.
        $this->post(route('admin.users.store'), [
            'name' => 'Teknisi Dua',
            'identifier' => 'tkn002',
            'role' => User::TEKNISI,
            'faculty' => 'Sarpras',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('admin.users.index'));
        $newTech = User::where('identifier', 'TKN002')->firstOrFail();

        $this->put(route('admin.users.update', $newTech), [
            'name' => 'Teknisi Dua Updated',
            'identifier' => 'TKN002',
            'role' => User::TEKNISI,
            'faculty' => 'Sarpras FTK',
            'password' => 'sandibaru123',
            'password_confirmation' => 'sandibaru123',
        ])->assertRedirect(route('admin.users.index'));
        $this->assertSame('Teknisi Dua Updated', $newTech->fresh()->name);

        $this->patch(route('admin.users.toggle-status', $newTech))->assertRedirect();
        $this->assertFalse($newTech->fresh()->is_active);
        $this->patch(route('admin.users.toggle-status', $admin))->assertRedirect();
        $this->assertTrue($admin->fresh()->is_active);

        // Manajemen Gedung: tambah, ubah, gagal hapus jika ada ruangan, berhasil hapus jika kosong.
        $this->post(route('admin.buildings.store'), ['code' => 'd', 'name' => 'Gedung D'])->assertRedirect();
        $buildingD = Building::where('code', 'D')->firstOrFail();
        $this->put(route('admin.buildings.update', $buildingD), ['code' => 'D2', 'name' => 'Gedung D Baru'])->assertRedirect();
        $this->assertSame('D2', $buildingD->fresh()->code);

        $this->delete(route('admin.buildings.destroy', $this->building))->assertRedirect();
        $this->assertDatabaseHas('buildings', ['id' => $this->building->id]);
        $this->delete(route('admin.buildings.destroy', $buildingD))->assertRedirect();
        $this->assertDatabaseMissing('buildings', ['id' => $buildingD->id]);

        // Manajemen Ruangan & Cetak QR.
        $this->post(route('admin.rooms.store'), [
            'building_id' => $this->building->id,
            'code' => 'c-303',
            'name' => 'Lab 303',
            'floor' => 3,
        ])->assertRedirect();
        $this->assertDatabaseHas('rooms', ['code' => 'C-303']);

        $oldToken = $this->room->qr_token;
        $this->put(route('admin.rooms.update', $this->room), [
            'building_id' => $this->building->id,
            'code' => 'FTK.C.2.03.L',
            'name' => 'Lab Komputer Dasar',
            'floor' => 2,
            'reset_token' => '1',
        ])->assertRedirect();
        $this->assertNotSame($oldToken, $this->room->fresh()->qr_token);

        $this->post(route('admin.rooms.print'), ['rooms' => [$this->room->id]])
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertDontSee('Kampus Quest');
        $this->assertNotNull($this->room->fresh()->qr_printed_at);

        // Audit Laporan: pulihkan laporan yang ditolak teknisi & tolak laporan spam aktif.
        $this->room->refresh();
        $student = User::factory()->create();
        $report = $this->scanAndReport($student, 'ac', null, 'AC mati');
        $newTech->forceFill(['is_active' => true])->save();
        $this->actingAs($newTech);
        $this->post(route('technician.reject', $report), ['reason' => 'Kerusakan tidak ditemukan di lokasi']);

        $this->actingAs($admin)->post(route('admin.reports.restore', $report), ['audit_note' => 'Dicek ulang masih bermasalah'])
            ->assertRedirect();
        $this->assertSame(Report::MENUNGGU, $report->fresh()->status);

        $this->post(route('admin.reports.reject', $report), ['reason' => 'Laporan palsu atau tidak relevan'])
            ->assertRedirect();
        $this->assertSame(Report::DITOLAK, $report->fresh()->status);

        $this->get(route('admin.stats'))->assertOk();
    }

    public function test_roles_are_kept_apart(): void
    {
        $student = User::factory()->create();
        $this->actingAs($student)->get(route('admin.stats'))->assertForbidden();
        $this->actingAs($student)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($student)->get(route('technician.queue'))->assertForbidden();
        $this->actingAs(User::factory()->technician()->create())->get(route('scan'))->assertForbidden();
        auth()->logout();
        $this->get(route('profile'))->assertRedirect(route('login'));
    }

    public function test_photos_can_live_in_database_for_ephemeral_hosts(): void
    {
        config(['laporfasilitas.photo_store' => 'database']);
        $student = User::factory()->create();
        $report = $this->scanAndReport($student);

        Storage::disk('local')->assertMissing($report->photo_before);
        $this->assertDatabaseHas('photos', ['path' => $report->photo_before, 'mime' => 'image/jpeg']);
        $this->get(route('photo', [$report, 'before']))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_database_seeder_runs_cleanly_without_game_elements(): void
    {
        Building::query()->delete();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->assertSame(7, Building::count());
        $this->assertSame(22, Room::count());
        $this->assertTrue(Report::where('is_urgent', true)->exists());
        $this->assertTrue(Report::where('status', Report::DITOLAK)->exists());
        $demo01 = User::where('identifier', '2210001')->firstOrFail();
        $demo02 = User::where('identifier', '2210002')->firstOrFail();
        $this->assertGreaterThanOrEqual(5, $demo01->validReportsCount());
        $this->assertGreaterThanOrEqual(15, $demo02->validReportsCount());
    }
}
