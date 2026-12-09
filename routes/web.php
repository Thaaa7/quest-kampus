<?php

use App\Http\Controllers\Admin\BuildingController;
use App\Http\Controllers\Admin\FloorPlanController;
use App\Http\Controllers\Admin\ReportAuditController;
use App\Http\Controllers\Admin\RoomController as AdminRoomController;
use App\Http\Controllers\Admin\StatsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\Student\AllReportsController;
use App\Http\Controllers\Student\BuildingController as StudentBuildingController;
use App\Http\Controllers\Student\HomeController;
use App\Http\Controllers\Student\MyReportsController;
use App\Http\Controllers\Student\ProfileController;
use App\Http\Controllers\Student\RoomController;
use App\Http\Controllers\Student\ScanController;
use App\Http\Controllers\Technician\FloorPlanController as TechnicianFloorPlanController;
use App\Http\Controllers\Technician\QueueController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check() ? redirect(auth()->user()->homeRoute()) : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'show'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.attempt');
});
Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Halaman publik untuk verifikasi keaslian e-sertifikat oleh BEM atau umum tanpa login.
Route::get('/verifikasi', [CertificateController::class, 'verify'])->name('verify');
Route::get('/verifikasi/{serial}', [CertificateController::class, 'verifySerial'])->name('verify.show');

Route::middleware('auth')->group(function () {
    Route::get('/foto/{report}/{which}', PhotoController::class)
        ->whereIn('which', ['before', 'after', 'rejection'])
        ->name('photo');
    Route::get('/sertifikat/{certificate}/pdf', [CertificateController::class, 'pdf'])->name('certificate.pdf');

    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('/beranda', HomeController::class)->name('beranda');
        Route::get('/pindai', ScanController::class)->name('scan');
        Route::get('/gedung/{building}', [StudentBuildingController::class, 'show'])->name('buildings.show');
        Route::get('/ruangan/{room}', [RoomController::class, 'showById'])->name('rooms.show');
        Route::get('/lapor', [ReportController::class, 'createDirect'])->name('report.direct.create');
        Route::post('/lapor', [ReportController::class, 'storeDirect'])->name('report.direct.store');
        Route::get('/r/{token}', [RoomController::class, 'show'])->name('room.show');
        Route::get('/r/{token}/lapor', [ReportController::class, 'create'])->name('report.create');
        Route::post('/r/{token}/lapor', [ReportController::class, 'store'])->name('report.store');
        Route::get('/laporan', AllReportsController::class)->name('reports.index');
        Route::get('/laporan-saya', MyReportsController::class)->name('my-reports');
        Route::get('/laporan/{report}/konfirmasi', [ReportController::class, 'confirmShow'])->name('reports.confirm.show');
        Route::post('/laporan/{report}/konfirmasi', [ReportController::class, 'confirm'])->name('reports.confirm');
        Route::get('/profil', [ProfileController::class, 'show'])->name('profile');
        Route::post('/sertifikat/{tier}/klaim', [ProfileController::class, 'claim'])
            ->whereIn('tier', ['madya', 'utama'])
            ->name('certificate.claim');
    });

    Route::middleware('role:mahasiswa,teknisi,admin')->group(function () {
        Route::get('/ekspor/laporan/pdf', [ReportExportController::class, 'pdf'])->name('reports.export.pdf');
        Route::get('/ekspor/laporan/csv', [ReportExportController::class, 'csv'])->name('reports.export.csv');
        Route::get('/laporan/{report}', [ReportController::class, 'show'])->name('reports.show');
    });

    Route::middleware('role:teknisi')->prefix('teknisi')->name('technician.')->group(function () {
        Route::get('/', [QueueController::class, 'index'])->name('queue');
        Route::get('/denah', [TechnicianFloorPlanController::class, 'index'])->name('floorplans.index');
        Route::get('/denah/gambar/{floorPlan}', [TechnicianFloorPlanController::class, 'image'])->name('floorplans.image');
        Route::get('/denah/bawaan/{floor}', [TechnicianFloorPlanController::class, 'defaultImage'])->whereIn('floor', ['1', '2'])->name('floorplans.default-image');
        Route::get('/laporan/{report}', [QueueController::class, 'ticket'])->name('ticket');
        Route::post('/laporan/{report}/mulai', [QueueController::class, 'start'])->name('start');
        Route::post('/laporan/{report}/selesai', [QueueController::class, 'resolve'])->name('resolve');
        Route::post('/laporan/{report}/tolak', [QueueController::class, 'reject'])->name('reject');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::redirect('/', '/admin/statistik');
        Route::get('/statistik', StatsController::class)->name('stats');
        Route::get('/laporan', [ReportAuditController::class, 'index'])->name('reports');
        Route::post('/laporan/{report}/pulihkan', [ReportAuditController::class, 'restore'])->name('reports.restore');
        Route::post('/laporan/{report}/tolak', [ReportAuditController::class, 'reject'])->name('reports.reject');

        Route::get('/akun', [UserController::class, 'index'])->name('users.index');
        Route::post('/akun', [UserController::class, 'store'])->name('users.store');
        Route::get('/akun/{user}/ubah', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/akun/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/akun/{user}/status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');

        Route::get('/gedung', [BuildingController::class, 'index'])->name('buildings.index');
        Route::post('/gedung', [BuildingController::class, 'store'])->name('buildings.store');
        Route::put('/gedung/{building}', [BuildingController::class, 'update'])->name('buildings.update');
        Route::delete('/gedung/{building}', [BuildingController::class, 'destroy'])->name('buildings.destroy');

        Route::get('/ruangan', [AdminRoomController::class, 'index'])->name('rooms');
        Route::post('/ruangan', [AdminRoomController::class, 'store'])->name('rooms.store');
        Route::post('/ruangan/cetak', [AdminRoomController::class, 'print'])->name('rooms.print');
        Route::get('/ruangan/{room}/ubah', [AdminRoomController::class, 'edit'])->name('rooms.edit');
        Route::put('/ruangan/{room}', [AdminRoomController::class, 'update'])->name('rooms.update');

        Route::get('/denah', [FloorPlanController::class, 'index'])->name('floorplans.index');
        Route::post('/denah/gambar', [FloorPlanController::class, 'uploadImage'])->name('floorplans.upload');
        Route::get('/denah/gambar/{floorPlan}', [FloorPlanController::class, 'image'])->name('floorplans.image');
        Route::get('/denah/bawaan/{floor}', [FloorPlanController::class, 'defaultImage'])->whereIn('floor', ['1', '2'])->name('floorplans.default-image');
        Route::post('/denah/pin/{room}', [FloorPlanController::class, 'savePin'])->name('floorplans.pin.save');
        Route::delete('/denah/pin/{room}', [FloorPlanController::class, 'clearPin'])->name('floorplans.pin.clear');
        Route::post('/denah/reset-token/{room}', [FloorPlanController::class, 'resetToken'])->name('floorplans.reset-token');
    });
});
