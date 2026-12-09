<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class ReportAuditController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request)
    {
        $validTabs = ['ditolak', 'aktif', 'selesai'];
        $tab = in_array($request->query('tab'), $validTabs, true) ? $request->query('tab') : 'ditolak';

        $counts = [
            'ditolak' => Report::where('status', Report::DITOLAK)->count(),
            'aktif' => Report::open()->count(),
            'selesai' => Report::where('status', Report::SELESAI)->count(),
        ];

        $queue = Report::query()
            ->when($tab === 'ditolak', fn ($q) => $q->where('status', Report::DITOLAK)->latest('rejected_at'))
            ->when($tab === 'aktif', fn ($q) => $q->open()->orderByDesc('flagged_at')->latest())
            ->when($tab === 'selesai', fn ($q) => $q->where('status', Report::SELESAI)->latest('resolved_at'))
            ->with(['room.building', 'reporter', 'technician', 'rejector', 'auditor'])
            ->withCount('confirmations')
            ->get();

        $selected = $queue->firstWhere('number', $request->query('pilih')) ?? $queue->first();
        $history = null;
        if ($selected) {
            $reporter = $selected->reporter;
            $history = [
                'valid' => $reporter->reportedReports()->where('status', Report::SELESAI)->count(),
                'rejected' => $reporter->reportedReports()->where('status', Report::DITOLAK)->count(),
            ];
        }

        return view('admin.reports', [
            'tab' => $tab,
            'counts' => $counts,
            'queue' => $queue,
            'selected' => $selected,
            'history' => $history,
            'reasons' => config('laporfasilitas.reject_reasons'),
        ]);
    }

    public function restore(Request $request, Report $report)
    {
        $data = $request->validateWithBag('restore', [
            'audit_note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->reports->restoreByAdmin($request->user(), $report, $data['audit_note'] ?? null);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('admin.reports', $this->tab($request))->with('error', $e->getMessage());
        }

        return redirect()->route('admin.reports', ['tab' => 'aktif', 'pilih' => $report->number])
            ->with('status', "Laporan {$report->number} dipulihkan ke antrean menunggu teknisi.");
    }

    public function reject(Request $request, Report $report)
    {
        $data = $request->validateWithBag('reject', [
            'reason' => ['required', Rule::in(config('laporfasilitas.reject_reasons'))],
            'note' => ['nullable', 'string', 'max:500'],
        ], ['reason.required' => 'Pilih alasan penolakan laporan.']);

        try {
            $this->reports->rejectByAdmin($request->user(), $report, $data['reason'], $data['note'] ?? null);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('admin.reports', $this->tab($request))->with('error', $e->getMessage());
        }

        return redirect()->route('admin.reports', ['tab' => 'ditolak', 'pilih' => $report->number])
            ->with('status', "Laporan {$report->number} ditutup sebagai laporan tidak valid / bodong.");
    }

    private function tab(Request $request): array
    {
        $tab = $request->input('tab');

        return in_array($tab, ['ditolak', 'aktif', 'selesai'], true) ? ['tab' => $tab] : [];
    }
}
