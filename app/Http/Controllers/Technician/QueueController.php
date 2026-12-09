<?php

namespace App\Http\Controllers\Technician;

use App\Http\Controllers\Controller;
use App\Models\Building;
use App\Models\Report;
use App\Services\ReportService;
use App\Support\Categories;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class QueueController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request)
    {
        $validTabs = [Report::MENUNGGU, Report::SEDANG_DIKERJAKAN, Report::SELESAI, Report::DITOLAK];
        $tab = in_array($request->query('tab'), $validTabs, true) ? $request->query('tab') : Report::MENUNGGU;
        $building = $request->integer('gedung') ?: null;
        $category = in_array($request->query('kategori'), Categories::keys(), true) ? $request->query('kategori') : null;
        $priority = in_array($request->query('prioritas'), ['mendesak', 'normal'], true) ? $request->query('prioritas') : null;
        $search = trim((string) $request->query('q', ''));

        $base = fn () => Report::query()
            ->when($building, fn ($q) => $q->whereHas('room', fn ($r) => $r->where('building_id', $building)))
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($priority === 'mendesak', fn ($q) => $q->where('is_urgent', true))
            ->when($priority === 'normal', fn ($q) => $q->where('is_urgent', false))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(fn ($w) => $w->where('number', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('room', fn ($r) => $r->where('code', 'like', $like)->orWhere('name', 'like', $like)));
            });

        $counts = [
            Report::MENUNGGU => $base()->where('status', Report::MENUNGGU)->count(),
            Report::SEDANG_DIKERJAKAN => $base()->where('status', Report::SEDANG_DIKERJAKAN)->count(),
            Report::SELESAI => $base()->where('status', Report::SELESAI)->where('resolved_at', '>=', today())->count(),
            Report::DITOLAK => $base()->where('status', Report::DITOLAK)->count(),
        ];

        $urgentList = $tab === Report::MENUNGGU && $priority !== 'normal'
            ? $base()->where('status', Report::MENUNGGU)
                ->where('is_urgent', true)
                ->with(['room.building', 'reporter'])
                ->withCount('confirmations')
                ->orderByDesc('confirmations_count')
                ->oldest()
                ->get()
            : collect();

        $query = match ($tab) {
            Report::SEDANG_DIKERJAKAN => $base()->where('status', Report::SEDANG_DIKERJAKAN)->orderByDesc('is_urgent')->oldest('started_at'),
            Report::SELESAI => $base()->where('status', Report::SELESAI)->latest('resolved_at'),
            Report::DITOLAK => $base()->where('status', Report::DITOLAK)->latest('rejected_at'),
            default => $base()->where('status', Report::MENUNGGU)
                ->when($priority !== 'mendesak', fn ($q) => $q->where('is_urgent', false))
                ->orderByDesc('confirmations_count')
                ->oldest(),
        };

        $rows = $query->with(['room.building', 'reporter', 'rejector'])
            ->withCount('confirmations')
            ->paginate(12)
            ->withQueryString();

        $selected = $rows->getCollection()->firstWhere('number', $request->query('pilih'))
            ?? $urgentList->firstWhere('number', $request->query('pilih'))
            ?? $rows->first()
            ?? $urgentList->first();

        return view('technician.queue', [
            'tab' => $tab,
            'counts' => $counts,
            'urgentList' => $urgentList,
            'rows' => $rows,
            'selected' => $selected,
            'buildings' => Building::orderBy('name')->get(),
            'building' => $building,
            'category' => $category,
            'priority' => $priority,
            'search' => $search,
            'categories' => Categories::ALL,
            'filters' => array_filter([
                'gedung' => $building,
                'kategori' => $category,
                'prioritas' => $priority,
                'q' => $search !== '' ? $search : null,
            ]),
        ]);
    }

    public function ticket(Report $report)
    {
        $report->load('room.building', 'room.openReports', 'reporter', 'technician', 'rejector', 'auditor')
            ->loadCount('confirmations');

        return view('technician.ticket', [
            'report' => $report,
            'rejectReasons' => config('laporfasilitas.reject_reasons'),
        ]);
    }

    public function start(Request $request, Report $report)
    {
        try {
            $this->reports->start($request->user(), $report);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('technician.ticket', $report)->with('status', "Laporan {$report->number} sedang Anda kerjakan.");
    }

    public function resolve(Request $request, Report $report)
    {
        $data = $request->validate([
            'photo_after' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('laporfasilitas.photo_max_kb')],
            'technician_note' => ['nullable', 'string', 'max:500'],
        ], [
            'photo_after.required' => 'Unggah atau ambil foto bukti perbaikan (After) terlebih dahulu.',
            'photo_after.image' => 'Foto belum valid. Gunakan gambar JPG, PNG, atau WEBP.',
            'photo_after.max' => 'Ukuran foto maksimal 8 MB.',
        ]);

        try {
            $this->reports->resolve($request->user(), $report, $request->file('photo_after'), $data['technician_note'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('technician.ticket', $report)->with('resolved', true)->with('status', "Laporan {$report->number} selesai diperbaiki.");
    }

    public function reject(Request $request, Report $report)
    {
        $data = $request->validateWithBag('reject', [
            'reason' => ['required', Rule::in(config('laporfasilitas.reject_reasons'))],
            'technician_note' => ['nullable', 'string', 'max:500'],
            'photo_rejection' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('laporfasilitas.photo_max_kb')],
        ], [
            'reason.required' => 'Pilih alasan penolakan laporan bodong.',
            'photo_rejection.image' => 'Foto bukti kondisi lapangan tidak valid.',
        ]);

        try {
            $this->reports->rejectByTechnician(
                $request->user(),
                $report,
                $data['reason'],
                $data['technician_note'] ?? null,
                $request->file('photo_rejection')
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('technician.queue', ['tab' => Report::DITOLAK])
            ->with('status', "Laporan {$report->number} ditutup sebagai laporan tidak valid / bodong.");
    }
}
