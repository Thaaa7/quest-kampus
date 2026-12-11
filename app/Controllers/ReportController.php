<?php

namespace App\Controllers;

use App\Models\Building;
use App\Models\Report;
use App\Models\Room;
use App\Models\User;
use App\Services\ReportService;
use App\Support\Categories;
use App\Support\Request;
use App\Support\Validator;
use InvalidArgumentException;

class ReportController
{
    private const MESSAGES = [
        'room_id.required' => 'Pilih ruangan terlebih dahulu.',
        'room_id.exists' => 'Ruangan yang dipilih tidak ditemukan.',
        'category.required' => 'Pilih kategori kerusakan terlebih dahulu.',
        'photo.required' => 'Ambil atau unggah foto kerusakan terlebih dahulu.',
        'photo.image' => 'File foto tidak valid. Gunakan gambar JPG, PNG, atau WEBP.',
        'photo.mimes' => 'File foto tidak valid. Gunakan gambar JPG, PNG, atau WEBP.',
        'photo.max' => 'Ukuran foto maksimal 8 MB.',
        'description.required' => 'Tulis keterangan singkat kerusakannya.',
        'description.max' => 'Keterangan maksimal 200 karakter.',
    ];

    private ReportService $reports;

    public function __construct()
    {
        $this->reports = new ReportService;
    }

    private function reportRules(): array
    {
        return [
            'category' => ['required', ['in', Categories::keys()]],
            'description' => ['required', 'string', 'max:200'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('photo_max_kb')],
        ];
    }

    /** Form buat laporan langsung dari dashboard / halaman gedung / ruangan tanpa QR. */
    public function createDirect(Request $request): string
    {
        $forced = in_array($request->query('beda'), Categories::keys(), true) ? $request->query('beda') : null;
        $buildings = Building::all('name');

        $roomId = old('room_id', $request->integer('ruangan'));
        $room = $roomId ? Room::find($roomId) : null;
        $selectedBuildingId = $room?->building_id ?: ($request->integer('gedung') ?: ($buildings[0]->id ?? null));

        // Laporan terbuka per ruangan, satu per kategori (yang paling lama), untuk deteksi duplikat di form.
        $duplicatesByRoom = [];
        foreach (Report::where(Report::OPEN.' ORDER BY created_at, id') as $r) {
            if ($r->category === $forced) {
                continue;
            }
            $duplicatesByRoom[$r->room_id][$r->category] ??= route('reports.confirm.show', $r);
        }

        return view('student.report', [
            'viaQr' => false,
            'room' => $room,
            'buildings' => $buildings,
            'selectedBuildingId' => $selectedBuildingId,
            'categories' => Categories::ALL,
            'symptoms' => Categories::symptoms(),
            'duplicates' => $room ? ($duplicatesByRoom[$room->id] ?? []) : [],
            'duplicatesByRoom' => $duplicatesByRoom,
            'forced' => $forced,
        ]);
    }

    /** Simpan laporan langsung dari dashboard tanpa wajib QR scan. */
    public function storeDirect(Request $request): never
    {
        $data = Validator::validate(['room_id' => ['required', 'exists:rooms,id']] + $this->reportRules(), self::MESSAGES);

        $this->storeFor($request, Room::find($data['room_id']), $data);
    }

    /** Form buat laporan via jalur cepat QR ruangan. */
    public function create(Request $request, string $token): string
    {
        $room = $this->room($token);
        $_SESSION['scans'][$room->id] = time();

        $forced = in_array($request->query('beda'), Categories::keys(), true) ? $request->query('beda') : null;

        $duplicates = [];
        foreach ($room->openReports as $r) {
            if ($r->category !== $forced) {
                $duplicates[$r->category] = route('reports.confirm.show', $r);
            }
        }

        return view('student.report', [
            'viaQr' => true,
            'room' => $room,
            'buildings' => [],
            'selectedBuildingId' => $room->building_id,
            'categories' => Categories::ALL,
            'symptoms' => Categories::symptoms(),
            'duplicates' => $duplicates,
            'duplicatesByRoom' => [$room->id => $duplicates],
            'forced' => $forced,
        ]);
    }

    /** Simpan laporan via jalur cepat QR ruangan. */
    public function store(Request $request, string $token): never
    {
        $room = $this->room($token);
        $_SESSION['scans'][$room->id] = time();

        $this->storeFor($request, $room, Validator::validate($this->reportRules(), self::MESSAGES));
    }

    private function storeFor(Request $request, Room $room, array $data): never
    {
        $forced = $request->input('force_new') === $data['category'];
        if (! $forced && $duplicate = $this->reports->findDuplicate($room, $data['category'])) {
            redirect(route('reports.confirm.show', $duplicate));
        }

        $report = $this->reports->create($request->user(), $room, $data['category'], $data['description'], $request->file('photo'));

        redirect(route('reports.show', $report), ['created' => true]);
    }

    public function confirmShow(Request $request, Report $report): string
    {
        if ($report->reporter_id === $request->user()->id) {
            redirect(route('reports.show', $report));
        }

        return view('student.confirm', [
            'report' => $report,
            'confirmed' => $report->isConfirmedBy($request->user()),
            'scanned' => true,
            'recent' => $report->recentConfirmations(),
            'supporters' => $report->latestSupporters(8),
        ]);
    }

    public function confirm(Request $request, Report $report): never
    {
        try {
            $urgent = $this->reports->confirm($request->user(), $report);
        } catch (InvalidArgumentException $e) {
            redirect(route('reports.show', $report), ['error' => $e->getMessage()]);
        }

        redirect(route('reports.confirm.show', $report), ['status' => $urgent
            ? 'Konfirmasi Anda menaikkan laporan ini menjadi Prioritas Mendesak dan ditempatkan di bagian atas antrean teknisi.'
            : 'Konfirmasi Anda telah dicatat untuk memperkuat laporan ini.']);
    }

    public function show(Request $request, Report $report): string
    {
        $user = $request->user();

        return view('reports.show', [
            'report' => $report,
            'user' => $user,
            'role' => $user->hasRole(User::MAHASISWA) ? $report->roleOf($user) : null,
            'recent' => $report->isOpen() ? $report->recentConfirmations() : 0,
        ]);
    }

    private function room(string $token): Room
    {
        return Room::findByToken($token) ?? abort(404);
    }
}
