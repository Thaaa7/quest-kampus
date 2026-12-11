<?php

/* Data contoh awal untuk mencoba seluruh alur pelaporan fasilitas kampus. Dipanggil dari setup.php. */

use App\Models\Building;
use App\Models\Report;
use App\Models\ReportConfirmation;
use App\Models\Room;
use App\Models\User;
use App\Support\Categories;
use App\Support\PhotoStore;

function seed_demo_data(): void
{
    transaction(function () {
        $password = 'laporfasilitas';

        User::create(['name' => 'Admin Sarpras Demo', 'identifier' => 'ADM001', 'role' => User::ADMIN, 'faculty' => 'Unit Sarpras FTK', 'password' => $password]);
        $tech = User::create(['name' => 'Teknisi Budi Demo', 'identifier' => 'TKN001', 'role' => User::TEKNISI, 'faculty' => 'Tim Pemeliharaan FTK', 'password' => $password]);

        $s = [];
        for ($i = 1; $i <= 16; $i++) {
            $s[$i] = User::create([
                'name' => sprintf('Pelapor Demo %02d', $i),
                'identifier' => sprintf('2210%03d', $i),
                'role' => User::MAHASISWA,
                'faculty' => $i <= 14 ? 'Fakultas Teknik dan Kejuruan' : 'Fakultas Ekonomi',
                'password' => $password,
            ]);
        }

        $rooms = seed_rooms();
        $ago = fn (string $modify) => now()->modify($modify);

        // Prioritas Mendesak: AC Lab Komputer Dasar, 12 konfirmasi dalam 48 menit.
        $urgent = seed_report($rooms['FTK.C.2.03.L'], $s[3], 'ac', 'AC tidak menyala sejak pagi, ruangan terasa panas', $ago('-132 minutes'));
        seed_confirmations($urgent, $s, [1, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14], $ago('-126 minutes'), 4);
        $urgent->forceFill(['is_urgent' => true, 'urgent_at' => $ago('-84 minutes')])->save();

        // Antrean normal menunggu.
        $lamp = seed_report($rooms['FTK.E.2.02'], $s[1], 'listrik', 'Dua lampu depan mati dan berkedip', $ago('-190 minutes'));
        seed_confirmations($lamp, $s, [2, 3, 4, 5, 6], $ago('-170 minutes'), 9);

        $wifi = seed_report($rooms['FTK.E.1.01.L'], $s[5], 'internet', 'Wi-Fi tidak terhubung di ruangan', $ago('-85 minutes'));
        seed_confirmations($wifi, $s, [6, 7, 8, 9], $ago('-80 minutes'), 6);

        $chair = seed_report($rooms['FTK.A.1.01'], $s[7], 'furnitur', 'Kursi baris ketiga patah', $ago('-302 minutes'));
        seed_confirmations($chair, $s, [8, 9], $ago('-250 minutes'), 30);

        $tap = seed_report($rooms['FTK.B.2.01.L'], $s[1], 'air', 'Wastafel di depan lab bocor terus', $ago('-160 minutes'));
        seed_confirmations($tap, $s, [10, 11], $ago('-140 minutes'), 20);

        $proj = seed_report($rooms['FTK.C.1.03.L'], $s[9], 'proyektor', 'Proyektor berkedip saat dipakai', $ago('-22 minutes'));
        seed_confirmations($proj, $s, [10], $ago('-15 minutes'), 1);

        // Sedang dikerjakan teknisi.
        $door = seed_report($rooms['FTK.E.2.04'], $s[4], 'pintu', 'Pintu utama tidak bisa dikunci', $ago('-240 minutes'));
        seed_confirmations($door, $s, [1, 2, 3], $ago('-230 minutes'), 15);
        $door->forceFill(['status' => Report::SEDANG_DIKERJAKAN, 'technician_id' => $tech->id, 'started_at' => $ago('-35 minutes')])->save();

        // Laporan ditandai sistem untuk audit (belum ditutup).
        $flagged = seed_report($rooms['FTK.A.2.01'], $s[15], 'lainnya', 'Ada bunyi dengung dari sudut ruangan', $ago('-3 hours'));
        $flagged->forceFill(['flagged_reason' => '3 laporan dari akun yang sama dalam 10 menit', 'flagged_at' => $ago('-3 hours')])->save();

        // Laporan bodong yang ditutup langsung oleh teknisi.
        $rejected = seed_report($rooms['FTK.C.2.02.L'], $s[1], 'furnitur', 'Kursi rusak di baris belakang', $ago('-2 days'));
        $rejected->forceFill([
            'status' => Report::DITOLAK,
            'rejected_by' => $tech->id,
            'rejected_at' => $ago('-2 days')->modify('+2 hours'),
            'reject_reason' => 'Kerusakan tidak ditemukan di lokasi',
            'technician_note' => 'Sudah dicek di FTK.C.2.02.L, seluruh kursi dalam kondisi layak pakai.',
        ])->save();

        // Riwayat selesai dalam 30 hari terakhir: [ruangan, pelapor, kategori, keterangan, hari lalu, menit perbaikan].
        $resolvedSeed = [
            ['FTK.C.2.03.L', 1, 'proyektor', 'Proyektor tidak menampilkan gambar', 6, 192],
            ['FTK.E.2.02', 1, 'ac', 'AC bocor menetes ke meja', 3, 260],
            ['FTK.A.1.01', 1, 'furnitur', 'Meja dosen goyang', 12, 410],
            ['FTK.E.1.01.L', 1, 'listrik', 'Stopkontak meja mati', 20, 300],
            ['FTK.C.2.02.L', 1, 'ac', 'AC berbunyi keras', 14, 140],
            ['FTK.C.2.03.L', 2, 'listrik', 'Lampu depan berkedip', 18, 105],
            ['FTK.A.2.01', 2, 'proyektor', 'Kabel HDMI putus', 4, 95],
            ['FTK.E.2.04', 2, 'internet', 'Colokan LAN tidak berfungsi', 9, 75],
            ['FTK.B.2.01.L', 2, 'air', 'Keran air di depan lab macet', 2, 55],
            ['FTK.C.1.03.L', 2, 'pintu', 'Engsel jendela lepas', 25, 320],
            ['FTK.E.2.02', 2, 'furnitur', 'Papan tulis putih tergores berat', 15, 180],
            ['FTK.A.1.02', 2, 'listrik', 'Lampu tengah padam total', 19, 130],
            ['FTK.C.2.03.L', 2, 'internet', 'Akses poin Wi-Fi mati', 21, 90],
            ['FTK.E.1.01.L', 2, 'ac', 'Remote AC tidak merespons', 22, 65],
            ['FTK.E.2.04', 2, 'proyektor', 'Layar proyektor macet', 24, 210],
            ['FTK.B.2.01.L', 2, 'pintu', 'Slot kunci jendela patah', 26, 110],
            ['FTK.C.2.02.L', 2, 'listrik', 'Saklar lampu depan longgar', 27, 85],
            ['FTK.A.2.02', 2, 'ac', 'Filter AC berdebu tebal', 28, 125],
            ['FTK.C.1.03.L', 2, 'air', 'Dispenser ruang lab menetes', 11, 145],
            ['FTK.E.2.02', 2, 'pintu', 'Penutup pintu otomatis lepas', 1, 70],
        ];

        foreach ($resolvedSeed as $i => [$code, $reporterIdx, $cat, $desc, $daysAgo, $minutes]) {
            $created = $ago("-{$daysAgo} days")->setTime(9, 10 + ($i % 40));
            $r = seed_report($rooms[$code], $s[$reporterIdx], $cat, $desc, $created);
            seed_confirmations($r, $s, [($reporterIdx % 14) + 1, (($reporterIdx + 1) % 14) + 1], $created->modify('+10 minutes'), 5);
            $r->forceFill([
                'status' => Report::SELESAI,
                'technician_id' => $tech->id,
                'started_at' => $created->modify('+'.intdiv($minutes, 2).' minutes'),
                'resolved_at' => $created->modify("+{$minutes} minutes"),
                'photo_after' => seed_photo($r, 'after'),
                'technician_note' => 'Perbaikan telah diselesaikan dan diuji normal.',
            ])->save();
        }

        // Dua laporan selesai sebelumnya yang sempat berstatus Mendesak untuk tren mingguan.
        foreach (Report::where("reports.status = 'selesai' ORDER BY id LIMIT 2") as $r) {
            $r->forceFill(['is_urgent' => true, 'urgent_at' => $r->created_at->modify('+30 minutes')])->save();
        }
    });
}

/** Ruangan asli FTK Undiksha dari database/data/ruangan-ftk.php. @return array<string, Room> */
function seed_rooms(): array
{
    $data = require __DIR__.'/data/ruangan-ftk.php';
    $buildings = [];
    foreach ($data['buildings'] as $code => $name) {
        $buildings[$code] = Building::create(['code' => $code, 'name' => $name]);
    }

    $pins = [
        // Lantai 1 (denah_1.png)
        'FTK.A.1.01' => [37.5, 62.5, 'Samping pintu R. Sidang Dekanat Lt. 1'],
        'FTK.C.1.01.L' => [24.2, 39.0, 'Pintu masuk Lab LCI di koridor tengah Lt. 1'],
        'FTK.C.1.02.L' => [24.8, 51.2, 'Kusen pintu R. Kuliah Hybrid / Lab MI I'],
        'FTK.C.1.03.L' => [11.4, 52.0, 'Pintu masuk Lab Ilmu Komputer sisi barat'],
        'FTK.E.1.01.L' => [70.5, 38.7, 'Pintu sisi barat Ruang Kuliah Lt. 1 Gedung E'],
        'FTK.E.1.02.L' => [83.5, 38.7, 'Pintu sisi timur Ruang Kuliah Lt. 1 Gedung E'],
        // Lantai 2 (denah_2.png)
        'FTK.A.2.01' => [36.0, 56.0, 'Kusen pintu Ruang Microteaching Lt. 2'],
        'FTK.B.2.01.L' => [53.3, 41.5, 'Kusen pintu masuk Lab MI Lt. 2'],
        'FTK.B.2.03.L' => [59.9, 41.8, 'Dinding samping pintu Lab Jaringan'],
        'FTK.C.2.02.L' => [12.2, 48.5, 'Pintu masuk Lab SI / Riset Sistem Informasi'],
        'FTK.C.2.03.L' => [23.9, 37.8, 'Kusen pintu kiri Lab of Informatics (140 cm)'],
        'FTK.E.2.02' => [77.2, 38.2, 'Pintu depan area Prodi SI Lt. 2'],
        'FTK.E.2.03' => [83.0, 29.8, 'Kusen pintu area PTI Lt. 2'],
        'FTK.E.2.04' => [73.5, 23.8, 'Pintu depan area Ilkom / TI Lt. 2'],
    ];

    $rooms = [];
    foreach ($data['rooms'] as [$building, $code, $name, $floor]) {
        $room = Room::create([
            'building_id' => $buildings[$building]->id,
            'code' => $code,
            'name' => $name,
            'floor' => $floor,
            'qr_pin_x' => $pins[$code][0] ?? null,
            'qr_pin_y' => $pins[$code][1] ?? null,
            'qr_location_note' => $pins[$code][2] ?? null,
            'qr_needs_reprint' => false,
        ]);
        if (! in_array($code, ['FTK.A.1.02', 'FTK.A.2.02'], true)) {
            $room->forceFill(['qr_printed_at' => new DateTimeImmutable('2026-11-03 10:00')])->save();
        }
        $rooms[$code] = $room;
    }

    return $rooms;
}

function seed_report(Room $room, User $reporter, string $category, string $description, DateTimeImmutable $at): Report
{
    $report = Report::create([
        'room_id' => $room->id,
        'reporter_id' => $reporter->id,
        'category' => $category,
        'description' => $description,
        'photo_before' => 'pending',
    ]);
    $report->forceFill([
        'number' => sprintf('LP-%s-%04d', $at->format('ym'), $report->id),
        'status' => Report::MENUNGGU,
        'is_urgent' => false,
        'created_at' => $at,
    ])->save();
    $report->forceFill(['photo_before' => seed_photo($report, 'before')])->save();

    return $report;
}

function seed_confirmations(Report $report, array $students, array $studentIds, DateTimeImmutable $start, int $stepMinutes): void
{
    foreach (array_values($studentIds) as $n => $id) {
        if ($students[$id]->id === $report->reporter_id) {
            continue;
        }
        $c = ReportConfirmation::create(['report_id' => $report->id, 'user_id' => $students[$id]->id]);
        $c->forceFill(['created_at' => $start->modify('+'.($n * $stepMinutes).' minutes')])->save();
    }
}

/** Gambar pengganti foto contoh untuk data demo. */
function seed_photo(Report $report, string $which): string
{
    $label = $which === 'after' ? 'Foto contoh: sesudah perbaikan' : 'Foto contoh: '.Categories::short($report->category);
    $bg = $which === 'after' ? '#ECFDF5' : '#EFF6FF';
    $stroke = $which === 'after' ? '#16A34A' : '#2563EB';
    $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600" viewBox="0 0 800 600">
  <rect width="800" height="600" fill="{$bg}"/>
  <rect x="24" y="24" width="752" height="552" rx="16" fill="none" stroke="{$stroke}" stroke-width="2" stroke-dasharray="12 10"/>
  <text x="400" y="290" text-anchor="middle" font-family="sans-serif" font-size="32" fill="#0F172A">{$label}</text>
  <text x="400" y="340" text-anchor="middle" font-family="monospace" font-size="24" fill="#64748B">{$report->number}</text>
</svg>
SVG;
    $path = "reports/demo-{$report->id}-{$which}.svg";
    PhotoStore::put($path, $svg, 'image/svg+xml');

    return $path;
}
