<?php

namespace App\Controllers\Technician;

use App\Models\Building;
use App\Models\Report;
use App\Services\ReportService;
use App\Support\Categories;
use App\Support\Request;
use App\Support\Validator;
use InvalidArgumentException;

class QueueController
{
    private ReportService $reports;

    public function __construct()
    {
        $this->reports = new ReportService;
    }

    public function index(Request $request): string
    {
        $validTabs = [Report::MENUNGGU, Report::SEDANG_DIKERJAKAN, Report::SELESAI, Report::DITOLAK];
        $tab = in_array($request->query('tab'), $validTabs, true) ? $request->query('tab') : Report::MENUNGGU;
        $building = $request->integer('gedung') ?: null;
        $category = in_array($request->query('kategori'), Categories::keys(), true) ? $request->query('kategori') : null;
        $priority = in_array($request->query('prioritas'), ['mendesak', 'normal'], true) ? $request->query('prioritas') : null;
        $search = trim((string) $request->query('q', ''));

        [$base, $params] = Report::filters($building, $category, $priority, $search);
        $status = fn (string $s) => $base." AND reports.status = '{$s}'";

        $counts = [
            Report::MENUNGGU => Report::count($status(Report::MENUNGGU), $params),
            Report::SEDANG_DIKERJAKAN => Report::count($status(Report::SEDANG_DIKERJAKAN), $params),
            Report::SELESAI => Report::count($status(Report::SELESAI).' AND resolved_at >= ?', [...$params, today()->format('Y-m-d H:i:s')]),
            Report::DITOLAK => Report::count($status(Report::DITOLAK), $params),
        ];

        $urgentList = $tab === Report::MENUNGGU && $priority !== 'normal'
            ? Report::where($status(Report::MENUNGGU).' AND is_urgent = 1 ORDER BY confirmations_count DESC, created_at, id', $params)
            : [];

        [$where, $order] = match ($tab) {
            Report::SEDANG_DIKERJAKAN => [$status(Report::SEDANG_DIKERJAKAN), 'is_urgent DESC, started_at, id'],
            Report::SELESAI => [$status(Report::SELESAI), 'resolved_at DESC, id DESC'],
            Report::DITOLAK => [$status(Report::DITOLAK), 'rejected_at DESC, id DESC'],
            default => [$status(Report::MENUNGGU).($priority !== 'mendesak' ? ' AND is_urgent = 0' : ''), 'confirmations_count DESC, created_at, id'],
        };
        $rows = Report::paginate($where, $params, $order, 12);

        $pick = $request->query('pilih');
        $selected = null;
        foreach ([...$rows->items(), ...$urgentList] as $r) {
            if ($r->number === $pick) {
                $selected = $r;
                break;
            }
        }
        $selected ??= $rows->first() ?? ($urgentList[0] ?? null);

        return view('technician.queue', [
            'tab' => $tab,
            'counts' => $counts,
            'urgentList' => $urgentList,
            'rows' => $rows,
            'selected' => $selected,
            'buildings' => Building::all('name'),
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

    public function ticket(Request $request, Report $report): string
    {
        return view('technician.ticket', [
            'report' => $report,
            'rejectReasons' => config('reject_reasons'),
        ]);
    }

    public function start(Request $request, Report $report): never
    {
        try {
            $this->reports->start($request->user(), $report);
        } catch (InvalidArgumentException $e) {
            back(['error' => $e->getMessage()]);
        }

        redirect(route('technician.ticket', $report), ['status' => "Laporan {$report->number} sedang Anda kerjakan."]);
    }

    public function resolve(Request $request, Report $report): never
    {
        $data = Validator::validate([
            'photo_after' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('photo_max_kb')],
            'technician_note' => ['nullable', 'string', 'max:500'],
        ], [
            'photo_after.required' => 'Unggah atau ambil foto bukti perbaikan (After) terlebih dahulu.',
            'photo_after.image' => 'Foto belum valid. Gunakan gambar JPG, PNG, atau WEBP.',
            'photo_after.mimes' => 'Foto belum valid. Gunakan gambar JPG, PNG, atau WEBP.',
            'photo_after.max' => 'Ukuran foto maksimal 8 MB.',
        ]);

        try {
            $this->reports->resolve($request->user(), $report, $request->file('photo_after'), $data['technician_note']);
        } catch (InvalidArgumentException $e) {
            back(['error' => $e->getMessage()]);
        }

        redirect(route('technician.ticket', $report), ['resolved' => true, 'status' => "Laporan {$report->number} selesai diperbaiki."]);
    }

    public function reject(Request $request, Report $report): never
    {
        $data = Validator::validate([
            'reason' => ['required', ['in', config('reject_reasons')]],
            'technician_note' => ['nullable', 'string', 'max:500'],
            'photo_rejection' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('photo_max_kb')],
        ], [
            'reason.required' => 'Pilih alasan penolakan laporan bodong.',
            'photo_rejection.image' => 'Foto bukti kondisi lapangan tidak valid.',
            'photo_rejection.mimes' => 'Foto bukti kondisi lapangan tidak valid.',
        ], [], 'reject');

        try {
            $this->reports->rejectByTechnician($request->user(), $report, $data['reason'], $data['technician_note'], $request->file('photo_rejection'));
        } catch (InvalidArgumentException $e) {
            back(['error' => $e->getMessage()]);
        }

        redirect(route('technician.queue', ['tab' => Report::DITOLAK]), ['status' => "Laporan {$report->number} ditutup sebagai laporan tidak valid / bodong."]);
    }
}
