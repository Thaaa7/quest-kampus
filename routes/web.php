<?php

/* Daftar rute aplikasi. Nama rute dipakai route('nama') di controller dan tampilan. */

use App\Controllers\Admin\BuildingController;
use App\Controllers\Admin\FloorPlanController;
use App\Controllers\Admin\ReportAuditController;
use App\Controllers\Admin\RoomController as AdminRoomController;
use App\Controllers\Admin\StatsController;
use App\Controllers\Admin\UserController;
use App\Controllers\AuthController;
use App\Controllers\CertificateController;
use App\Controllers\PhotoController;
use App\Controllers\ReportController;
use App\Controllers\ReportExportController;
use App\Controllers\ReportLetterController;
use App\Controllers\Student\AllReportsController;
use App\Controllers\Student\BuildingController as StudentBuildingController;
use App\Controllers\Student\HomeController;
use App\Controllers\Student\MyReportsController;
use App\Controllers\Student\ProfileController;
use App\Controllers\Student\RoomController;
use App\Controllers\Student\ScanController;
use App\Controllers\Technician\FloorPlanController as TechnicianFloorPlanController;
use App\Controllers\Technician\QueueController;
use App\Models\Building;
use App\Models\Certificate;
use App\Models\FloorPlan;
use App\Models\Report;
use App\Models\Room;
use App\Models\User;
use App\Support\Router;

$r = router();

// Parameter rute otomatis diubah menjadi objek model (404 bila tidak ada).
$id = fn (string $class) => fn (string $v) => ctype_digit($v) ? $class::find((int) $v) : null;
$r->bind('report', fn (string $v) => Report::findByNumber($v));
$r->bind('room', $id(Room::class));
$r->bind('building', $id(Building::class));
$r->bind('user', $id(User::class));
$r->bind('floorPlan', $id(FloorPlan::class));
$r->bind('certificate', fn (string $v) => Certificate::first('serial = ?', [$v]));

$r->get('/', function () {
    redirect(auth() ? auth()->homeRoute() : route('login'));
}, 'home');

$r->group(['middleware' => ['guest']], function (Router $r) {
    $r->get('/masuk', [AuthController::class, 'show'], 'login');
    $r->post('/masuk', [AuthController::class, 'login'], 'login.attempt');
});
$r->group(['middleware' => ['auth']], fn (Router $r) => $r->post('/keluar', [AuthController::class, 'logout'], 'logout'));

// Halaman publik untuk verifikasi keaslian e-sertifikat oleh BEM atau umum tanpa login.
$r->get('/verifikasi', [CertificateController::class, 'verify'], 'verify');
$r->get('/verifikasi/{serial}', [CertificateController::class, 'verifySerial'], 'verify.show');

$r->group(['middleware' => ['auth']], function (Router $r) {
    $r->get('/foto/{report}/{which}', PhotoController::class, 'photo', ['which' => ['before', 'after', 'rejection']]);
    $r->get('/sertifikat/{certificate}/pdf', [CertificateController::class, 'pdf'], 'certificate.pdf');

    $r->group(['middleware' => ['role:mahasiswa']], function (Router $r) {
        $r->get('/beranda', HomeController::class, 'beranda');
        $r->get('/pindai', ScanController::class, 'scan');
        $r->get('/gedung/{building}', [StudentBuildingController::class, 'show'], 'buildings.show');
        $r->get('/ruangan/{room}', [RoomController::class, 'showById'], 'rooms.show');
        $r->get('/lapor', [ReportController::class, 'createDirect'], 'report.direct.create');
        $r->post('/lapor', [ReportController::class, 'storeDirect'], 'report.direct.store');
        $r->get('/r/{token}', [RoomController::class, 'show'], 'room.show');
        $r->get('/r/{token}/lapor', [ReportController::class, 'create'], 'report.create');
        $r->post('/r/{token}/lapor', [ReportController::class, 'store'], 'report.store');
        $r->get('/laporan', AllReportsController::class, 'reports.index');
        $r->get('/laporan-saya', MyReportsController::class, 'my-reports');
        $r->get('/laporan/{report}/konfirmasi', [ReportController::class, 'confirmShow'], 'reports.confirm.show');
        $r->post('/laporan/{report}/konfirmasi', [ReportController::class, 'confirm'], 'reports.confirm');
        $r->get('/profil', [ProfileController::class, 'show'], 'profile');
        $r->post('/sertifikat/{tier}/klaim', [ProfileController::class, 'claim'], 'certificate.claim', ['tier' => ['madya', 'utama']]);
    });

    $r->group(['middleware' => ['role:mahasiswa,teknisi,admin']], function (Router $r) {
        $r->get('/ekspor/laporan/pdf', [ReportExportController::class, 'pdf'], 'reports.export.pdf');
        $r->get('/ekspor/laporan/csv', [ReportExportController::class, 'csv'], 'reports.export.csv');
        $r->get('/ekspor/surat', [ReportLetterController::class, 'rekap'], 'reports.export.letter');
        $r->get('/laporan/{report}/surat', [ReportLetterController::class, 'show'], 'reports.letter');
        $r->get('/laporan/{report}', [ReportController::class, 'show'], 'reports.show');
    });

    $r->group(['middleware' => ['role:teknisi'], 'prefix' => '/teknisi', 'name' => 'technician.'], function (Router $r) {
        $r->get('/', [QueueController::class, 'index'], 'queue');
        $r->get('/denah', [TechnicianFloorPlanController::class, 'index'], 'floorplans.index');
        $r->get('/denah/gambar/{floorPlan}', [TechnicianFloorPlanController::class, 'image'], 'floorplans.image');
        $r->get('/denah/bawaan/{floor}', [TechnicianFloorPlanController::class, 'defaultImage'], 'floorplans.default-image', ['floor' => ['1', '2']]);
        $r->get('/laporan/{report}', [QueueController::class, 'ticket'], 'ticket');
        $r->post('/laporan/{report}/mulai', [QueueController::class, 'start'], 'start');
        $r->post('/laporan/{report}/selesai', [QueueController::class, 'resolve'], 'resolve');
        $r->post('/laporan/{report}/tolak', [QueueController::class, 'reject'], 'reject');
    });

    $r->group(['middleware' => ['role:admin'], 'prefix' => '/admin', 'name' => 'admin.'], function (Router $r) {
        $r->get('/', fn () => redirect(url('/admin/statistik')));
        $r->get('/statistik', StatsController::class, 'stats');
        $r->get('/laporan', [ReportAuditController::class, 'index'], 'reports');
        $r->post('/laporan/{report}/pulihkan', [ReportAuditController::class, 'restore'], 'reports.restore');
        $r->post('/laporan/{report}/tolak', [ReportAuditController::class, 'reject'], 'reports.reject');

        $r->get('/akun', [UserController::class, 'index'], 'users.index');
        $r->post('/akun', [UserController::class, 'store'], 'users.store');
        $r->get('/akun/{user}/ubah', [UserController::class, 'edit'], 'users.edit');
        $r->put('/akun/{user}', [UserController::class, 'update'], 'users.update');
        $r->patch('/akun/{user}/status', [UserController::class, 'toggleStatus'], 'users.toggle-status');

        $r->get('/gedung', [BuildingController::class, 'index'], 'buildings.index');
        $r->post('/gedung', [BuildingController::class, 'store'], 'buildings.store');
        $r->put('/gedung/{building}', [BuildingController::class, 'update'], 'buildings.update');
        $r->delete('/gedung/{building}', [BuildingController::class, 'destroy'], 'buildings.destroy');

        $r->get('/ruangan', [AdminRoomController::class, 'index'], 'rooms');
        $r->post('/ruangan', [AdminRoomController::class, 'store'], 'rooms.store');
        $r->post('/ruangan/cetak', [AdminRoomController::class, 'print'], 'rooms.print');
        $r->get('/ruangan/{room}/ubah', [AdminRoomController::class, 'edit'], 'rooms.edit');
        $r->put('/ruangan/{room}', [AdminRoomController::class, 'update'], 'rooms.update');

        $r->get('/denah', [FloorPlanController::class, 'index'], 'floorplans.index');
        $r->post('/denah/gambar', [FloorPlanController::class, 'uploadImage'], 'floorplans.upload');
        $r->get('/denah/gambar/{floorPlan}', [FloorPlanController::class, 'image'], 'floorplans.image');
        $r->get('/denah/bawaan/{floor}', [FloorPlanController::class, 'defaultImage'], 'floorplans.default-image', ['floor' => ['1', '2']]);
        $r->post('/denah/pin/{room}', [FloorPlanController::class, 'savePin'], 'floorplans.pin.save');
        $r->delete('/denah/pin/{room}', [FloorPlanController::class, 'clearPin'], 'floorplans.pin.clear');
        $r->post('/denah/reset-token/{room}', [FloorPlanController::class, 'resetToken'], 'floorplans.reset-token');
    });
});
