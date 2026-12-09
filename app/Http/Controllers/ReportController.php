<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Report;
use App\Models\Room;
use App\Models\User;
use App\Services\ReportService;
use App\Support\Categories;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    /** Form buat laporan langsung dari dashboard / halaman gedung / ruangan tanpa QR. */
    public function createDirect(Request $request)
    {
        $forced = in_array($request->query('beda'), Categories::keys(), true) ? $request->query('beda') : null;
        $buildings = Building::with(['rooms' => fn ($q) => $q->orderBy('floor')->orderBy('code')])->orderBy('name')->get();

        $roomId = old('room_id', $request->integer('ruangan'));
        $room = $roomId ? Room::with('building')->find($roomId) : null;
        $selectedBuildingId = $room?->building_id ?: ($request->integer('gedung') ?: $buildings->first()?->id);

        $duplicatesByRoom = Report::open()
            ->when($forced, fn ($q) => $q->where('category', '!=', $forced))
            ->oldest()
            ->get()
            ->groupBy('room_id')
            ->map(fn ($items) => $items->unique('category')->mapWithKeys(fn (Report $r) => [$r->category => route('reports.confirm.show', $r)]))
            ->all();

        $duplicates = $room ? ($duplicatesByRoom[$room->id] ?? collect()) : collect();

        return view('student.report', [
            'viaQr' => false,
            'room' => $room,
            'buildings' => $buildings,
            'selectedBuildingId' => $selectedBuildingId,
            'categories' => Categories::ALL,
            'symptoms' => Categories::symptoms(),
            'duplicates' => $duplicates,
            'duplicatesByRoom' => $duplicatesByRoom,
            'forced' => $forced,
        ]);
    }

    /** Simpan laporan langsung dari dashboard tanpa wajib QR scan. */
    public function storeDirect(Request $request)
    {
        $data = $request->validate([
            'room_id' => ['required', 'exists:rooms,id'],
            'category' => ['required', Rule::in(Categories::keys())],
            'description' => ['required', 'string', 'max:200'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('laporfasilitas.photo_max_kb')],
        ], [
            'room_id.required' => 'Pilih ruangan terlebih dahulu.',
            'room_id.exists' => 'Ruangan yang dipilih tidak ditemukan.',
            'category.required' => 'Pilih kategori kerusakan terlebih dahulu.',
            'photo.required' => 'Ambil atau unggah foto kerusakan terlebih dahulu.',
            'photo.image' => 'File foto tidak valid. Gunakan gambar JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 8 MB.',
            'description.required' => 'Tulis keterangan singkat kerusakannya.',
            'description.max' => 'Keterangan maksimal 200 karakter.',
        ]);

        $room = Room::with('building')->findOrFail($data['room_id']);
        $forced = $request->input('force_new') === $data['category'];

        if (! $forced && $duplicate = $this->reports->findDuplicate($room, $data['category'])) {
            return redirect()->route('reports.confirm.show', $duplicate);
        }

        $report = $this->reports->create($request->user(), $room, $data['category'], $data['description'], $request->file('photo'));

        return redirect()->route('reports.show', $report)->with('created', true);
    }

    /** Form buat laporan via jalur cepat QR ruangan. */
    public function create(Request $request, string $token)
    {
        $room = $this->room($token);
        $request->session()->put("scans.{$room->id}", now()->timestamp);

        $forced = in_array($request->query('beda'), Categories::keys(), true) ? $request->query('beda') : null;

        $duplicates = $room->openReports()->get()
            ->reject(fn (Report $r) => $r->category === $forced)
            ->mapWithKeys(fn (Report $r) => [$r->category => route('reports.confirm.show', $r)]);

        return view('student.report', [
            'viaQr' => true,
            'room' => $room,
            'buildings' => collect(),
            'selectedBuildingId' => $room->building_id,
            'categories' => Categories::ALL,
            'symptoms' => Categories::symptoms(),
            'duplicates' => $duplicates,
            'duplicatesByRoom' => [$room->id => $duplicates],
            'forced' => $forced,
        ]);
    }

    /** Simpan laporan via jalur cepat QR ruangan. */
    public function store(Request $request, string $token)
    {
        $room = $this->room($token);
        $request->session()->put("scans.{$room->id}", now()->timestamp);

        $data = $request->validate([
            'category' => ['required', Rule::in(Categories::keys())],
            'description' => ['required', 'string', 'max:200'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('laporfasilitas.photo_max_kb')],
        ], [
            'category.required' => 'Pilih kategori kerusakan terlebih dahulu.',
            'photo.required' => 'Ambil atau unggah foto kerusakan terlebih dahulu.',
            'photo.image' => 'File foto tidak valid. Gunakan gambar JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 8 MB.',
            'description.required' => 'Tulis keterangan singkat kerusakannya.',
            'description.max' => 'Keterangan maksimal 200 karakter.',
        ]);

        $forced = $request->input('force_new') === $data['category'];
        if (! $forced && $duplicate = $this->reports->findDuplicate($room, $data['category'])) {
            return redirect()->route('reports.confirm.show', $duplicate);
        }

        $report = $this->reports->create($request->user(), $room, $data['category'], $data['description'], $request->file('photo'));

        return redirect()->route('reports.show', $report)->with('created', true);
    }

    public function confirmShow(Request $request, Report $report)
    {
        if ($report->reporter_id === $request->user()->id) {
            return redirect()->route('reports.show', $report);
        }

        $report->load('room.building', 'reporter')->loadCount('confirmations');

        return view('student.confirm', [
            'report' => $report,
            'confirmed' => $report->isConfirmedBy($request->user()),
            'scanned' => true,
            'recent' => $report->recentConfirmations(),
            'supporters' => $report->confirmations()->with('user')->latest()->take(8)->get()->pluck('user'),
        ]);
    }

    public function confirm(Request $request, Report $report)
    {
        try {
            $urgent = $this->reports->confirm($request->user(), $report);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('reports.show', $report)->with('error', $e->getMessage());
        }

        $redirect = redirect()->route('reports.confirm.show', $report);

        return $urgent
            ? $redirect->with('status', 'Konfirmasi Anda menaikkan laporan ini menjadi Prioritas Mendesak dan ditempatkan di bagian atas antrean teknisi.')
            : $redirect->with('status', 'Konfirmasi Anda telah dicatat untuk memperkuat laporan ini.');
    }

    public function show(Request $request, Report $report)
    {
        $report->load('room.building', 'room.openReports', 'reporter', 'technician', 'rejector', 'auditor')
            ->loadCount('confirmations');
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
        return Room::where('qr_token', $token)->with('building')->firstOrFail();
    }
}
