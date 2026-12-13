<?php

namespace App\Controllers\Admin;

use App\Models\Report;
use App\Services\ReportService;
use App\Support\Request;
use App\Support\Validator;
use InvalidArgumentException;

class ReportAuditController
{
    private const TABS = ['ditolak', 'aktif', 'selesai'];

    public function index(Request $request): string
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'ditolak';

        $counts = [
            'ditolak' => Report::count("status = 'ditolak'"),
            'aktif' => Report::count(Report::OPEN),
            'selesai' => Report::count("status = 'selesai'"),
        ];

        $queue = Report::where(match ($tab) {
            'aktif' => Report::OPEN.' ORDER BY flagged_at IS NULL, flagged_at DESC, created_at DESC, id DESC',
            'selesai' => "reports.status = 'selesai' ORDER BY resolved_at DESC, id DESC",
            default => "reports.status = 'ditolak' ORDER BY rejected_at DESC, id DESC",
        });

        $selected = null;
        foreach ($queue as $r) {
            if ($r->number === $request->query('pilih')) {
                $selected = $r;
                break;
            }
        }
        $selected ??= $queue[0] ?? null;

        $history = $selected ? [
            'valid' => Report::count("reporter_id = ? AND status = 'selesai'", [$selected->reporter_id]),
            'rejected' => Report::count("reporter_id = ? AND status = 'ditolak'", [$selected->reporter_id]),
        ] : null;

        return view('admin.reports', [
            'tab' => $tab,
            'counts' => $counts,
            'queue' => $queue,
            'selected' => $selected,
            'history' => $history,
            'reasons' => config('reject_reasons'),
        ]);
    }

    public function restore(Request $request, Report $report): never
    {
        $data = Validator::validate(['audit_note' => ['nullable', 'string', 'max:500']], [], [], 'restore');

        try {
            (new ReportService)->restoreByAdmin($request->user(), $report, $data['audit_note']);
        } catch (InvalidArgumentException $e) {
            redirect(route('admin.reports', $this->tab($request)), ['error' => $e->getMessage()]);
        }

        redirect(route('admin.reports', ['tab' => 'aktif', 'pilih' => $report->number]), ['status' => "Laporan {$report->number} dipulihkan ke antrean menunggu teknisi."]);
    }

    public function reject(Request $request, Report $report): never
    {
        $data = Validator::validate([
            'reason' => ['required', ['in', config('reject_reasons')]],
            'note' => ['nullable', 'string', 'max:500'],
        ], ['reason.required' => 'Pilih alasan penolakan laporan.'], [], 'reject');

        try {
            (new ReportService)->rejectByAdmin($request->user(), $report, $data['reason'], $data['note']);
        } catch (InvalidArgumentException $e) {
            redirect(route('admin.reports', $this->tab($request)), ['error' => $e->getMessage()]);
        }

        redirect(route('admin.reports', ['tab' => 'ditolak', 'pilih' => $report->number]), ['status' => "Laporan {$report->number} ditutup sebagai laporan tidak valid / bodong."]);
    }

    private function tab(Request $request): array
    {
        $tab = $request->input('tab');

        return in_array($tab, self::TABS, true) ? ['tab' => $tab] : [];
    }
}
