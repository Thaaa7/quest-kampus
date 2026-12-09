<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Report;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    private Building $buildingC;

    private Building $buildingE;

    private Room $roomC;

    private Room $roomE;

    private User $student;

    private User $otherStudent;

    private User $technician;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildingC = Building::create(['code' => 'C', 'name' => 'Gedung C']);
        $this->buildingE = Building::create(['code' => 'E', 'name' => 'Gedung E']);
        $this->roomC = Room::create([
            'building_id' => $this->buildingC->id,
            'code' => 'FTK.C.2.03.L',
            'name' => 'Lab Komputer Dasar',
            'floor' => 2,
        ]);
        $this->roomE = Room::create([
            'building_id' => $this->buildingE->id,
            'code' => 'FTK.E.1.01.L',
            'name' => 'IKI Barat',
            'floor' => 1,
        ]);

        $this->student = User::factory()->create(['identifier' => '2210001', 'name' => 'Pelapor Aktif']);
        $this->otherStudent = User::factory()->create(['identifier' => '2210888', 'name' => 'Pelapor Rahasia']);
        $this->technician = User::factory()->technician()->create(['identifier' => 'TKN001', 'name' => 'Teknisi Budi']);
        $this->admin = User::factory()->admin()->create(['identifier' => 'ADM001', 'name' => 'Admin Kampus']);
    }

    private function makeReport(array $attrs): Report
    {
        static $seq = 1;
        $report = Report::create([
            'room_id' => $attrs['room_id'] ?? $this->roomC->id,
            'reporter_id' => $attrs['reporter_id'] ?? $this->otherStudent->id,
            'category' => $attrs['category'] ?? 'ac',
            'description' => $attrs['description'] ?? 'Deskripsi contoh',
            'photo_before' => 'reports/before.jpg',
        ]);

        $extras = array_merge([
            'number' => sprintf('LP-2612-%04d', $seq++),
            'status' => Report::MENUNGGU,
        ], array_diff_key($attrs, array_flip(['room_id', 'reporter_id', 'category', 'description'])));

        $report->forceFill($extras)->save();

        return $report->fresh();
    }

    public function test_guest_is_redirected_when_accessing_report_exports(): void
    {
        $this->get(route('reports.export.pdf'))->assertRedirect(route('login'));
        $this->get(route('reports.export.csv'))->assertRedirect(route('login'));
    }

    public function test_admin_and_technician_can_download_complete_pdf_and_csv_without_qr_token(): void
    {
        $urgentOpen = $this->makeReport([
            'category' => 'ac',
            'description' => 'AC ruang lab mati total',
            'status' => Report::SEDANG_DIKERJAKAN,
            'is_urgent' => true,
            'urgent_at' => now()->subHours(2),
            'technician_id' => $this->technician->id,
            'started_at' => now()->subHour(),
        ]);
        $fixed = $this->makeReport([
            'room_id' => $this->roomE->id,
            'category' => 'listrik',
            'description' => 'Lampu depan redup',
            'status' => Report::SELESAI,
            'technician_id' => $this->technician->id,
            'started_at' => now()->subHours(4),
            'resolved_at' => now()->subHour(),
            'technician_note' => 'Balast lampu diganti baru',
            'photo_after' => 'reports/after.jpg',
        ]);
        $rejected = $this->makeReport([
            'category' => 'furnitur',
            'description' => 'Kursi fiktif',
            'status' => Report::DITOLAK,
            'rejected_by' => $this->technician->id,
            'rejected_at' => now()->subMinutes(30),
            'reject_reason' => 'Kerusakan tidak ditemukan di lokasi',
            'audited_by' => $this->admin->id,
            'audited_at' => now()->subMinutes(10),
            'audit_note' => 'Diverifikasi admin sesuai lapangan',
            'photo_rejection' => 'reports/reject.jpg',
        ]);

        foreach ([$this->admin, $this->technician] as $staff) {
            $pdf = $this->actingAs($staff)->get(route('reports.export.pdf'));
            $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringContainsString('attachment; filename="rekap-laporan-fasilitas-', (string) $pdf->headers->get('Content-Disposition'));
            $this->assertStringContainsString('.pdf"', (string) $pdf->headers->get('Content-Disposition'));
            $this->assertStringStartsWith('%PDF', $pdf->getContent());

            $csvRes = $this->actingAs($staff)->get(route('reports.export.csv'));
            $csvRes->assertOk();
            $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));
            $this->assertStringContainsString('.csv"', (string) $csvRes->headers->get('Content-Disposition'));

            $csv = $csvRes->getContent();
            $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
            $this->assertStringContainsString('#'.$urgentOpen->number, $csv);
            $this->assertStringContainsString('AC ruang lab mati total', $csv);
            $this->assertStringContainsString('Balast lampu diganti baru', $csv);
            $this->assertStringContainsString('Kursi fiktif', $csv);
            $this->assertStringContainsString('Kerusakan tidak ditemukan di lokasi', $csv);
            $this->assertStringContainsString('Diverifikasi admin sesuai lapangan', $csv);
            $this->assertStringContainsString('Pelapor Rahasia', $csv);
            $this->assertStringContainsString('2210888', $csv);
            $this->assertStringNotContainsString($this->roomC->qr_token, $csv);
            $this->assertStringNotContainsString($this->roomE->qr_token, $csv);
        }
    }

    public function test_student_can_download_detailed_pdf_and_csv_without_rejected_or_private_data(): void
    {
        $open = $this->makeReport([
            'category' => 'internet',
            'description' => 'Wi-Fi ruang sering putus',
            'status' => Report::MENUNGGU,
        ]);
        $fixed = $this->makeReport([
            'room_id' => $this->roomE->id,
            'category' => 'proyektor',
            'description' => 'Kabel HDMI proyektor longgar',
            'status' => Report::SELESAI,
            'technician_id' => $this->technician->id,
            'started_at' => now()->subHours(3),
            'resolved_at' => now()->subHour(),
            'technician_note' => 'Port HDMI dikencangkan dan diuji',
            'photo_after' => 'reports/after.jpg',
        ]);
        $rejected = $this->makeReport([
            'category' => 'lainnya',
            'description' => 'Laporan bodong tersembunyi',
            'status' => Report::DITOLAK,
            'rejected_by' => $this->technician->id,
            'rejected_at' => now(),
            'reject_reason' => 'Spam pelapor',
        ]);

        $pdf = $this->actingAs($this->student)->get(route('reports.export.pdf'));
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        // Mahasiswa tetap tidak bisa melihat laporan ditolak meski memaksa cakupan=ditolak.
        $csvRes = $this->actingAs($this->student)->get(route('reports.export.csv', ['cakupan' => 'ditolak']));
        $csvRes->assertOk();
        $csv = $csvRes->getContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Wi-Fi ruang sering putus', $csv);
        $this->assertStringContainsString('Kabel HDMI proyektor longgar', $csv);
        $this->assertStringContainsString('Port HDMI dikencangkan dan diuji', $csv);
        $this->assertStringNotContainsString('Laporan bodong tersembunyi', $csv);
        $this->assertStringNotContainsString('Spam pelapor', $csv);
        $this->assertStringNotContainsString('#'.$open->number, $csv);
        $this->assertStringNotContainsString('#'.$fixed->number, $csv);
        $this->assertStringNotContainsString('#'.$rejected->number, $csv);
        $this->assertStringNotContainsString('Pelapor Rahasia', $csv);
        $this->assertStringNotContainsString('2210888', $csv);
        $this->assertStringNotContainsString($this->roomC->qr_token, $csv);
        $this->assertStringNotContainsString($this->roomE->qr_token, $csv);
    }

    public function test_export_filters_and_csv_formula_neutralization_work(): void
    {
        $unfixed = $this->makeReport([
            'room_id' => $this->roomC->id,
            'category' => 'ac',
            'description' => '=SUM(A1:A2) AC menetes',
            'status' => Report::MENUNGGU,
        ]);
        $fixedOther = $this->makeReport([
            'room_id' => $this->roomE->id,
            'category' => 'listrik',
            'description' => 'Saklar rusak lama',
            'status' => Report::SELESAI,
            'technician_id' => $this->technician->id,
            'started_at' => now()->subDays(12),
            'resolved_at' => now()->subDays(11),
            'technician_note' => 'Diganti saklar baru',
            'photo_after' => 'reports/after.jpg',
        ]);
        $fixedOther->forceFill(['created_at' => now()->subDays(14)])->save();

        // Filter hanya yang belum diperbaiki.
        $csvUnfixed = $this->actingAs($this->admin)->get(route('reports.export.csv', ['cakupan' => 'belum']))->getContent();
        $this->assertStringContainsString("'=SUM(A1:A2) AC menetes", $csvUnfixed);
        $this->assertStringNotContainsString(',=SUM(A1:A2)', $csvUnfixed);
        $this->assertStringNotContainsString('Saklar rusak lama', $csvUnfixed);

        // Filter hanya yang sudah diperbaiki.
        $csvFixed = $this->actingAs($this->admin)->get(route('reports.export.csv', ['cakupan' => 'selesai']))->getContent();
        $this->assertStringNotContainsString($unfixed->number, $csvFixed);
        $this->assertStringContainsString('Saklar rusak lama', $csvFixed);

        // Filter gedung + kategori + periode 7 hari.
        $csvFiltered = $this->actingAs($this->admin)->get(route('reports.export.csv', [
            'periode' => '7',
            'gedung' => $this->buildingC->id,
            'kategori' => 'ac',
        ]))->getContent();
        $this->assertStringContainsString('#'.$unfixed->number, $csvFiltered);
        $this->assertStringNotContainsString('Saklar rusak lama', $csvFiltered);
    }

    public function test_download_trigger_buttons_and_dialog_render_for_all_roles(): void
    {
        foreach ([
            [$this->student, 'beranda'],
            [$this->student, 'reports.index'],
            [$this->student, 'my-reports'],
            [$this->technician, 'technician.queue'],
            [$this->admin, 'admin.stats'],
            [$this->admin, 'admin.reports'],
        ] as [$actor, $routeName]) {
            $this->actingAs($actor)
                ->get(route($routeName))
                ->assertOk()
                ->assertSee('data-dialog-open="export-reports-dialog"', false)
                ->assertSee('id="export-reports-dialog"', false)
                ->assertSee(route('reports.export.pdf'), false)
                ->assertSee(route('reports.export.csv'), false);
        }
    }
}
