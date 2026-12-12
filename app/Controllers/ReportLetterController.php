<?php

namespace App\Controllers;

use App\Models\Report;
use App\Models\User;
use App\Services\ReportLetterService;
use App\Support\Pdf;
use App\Support\Request;

class ReportLetterController
{
    /** Surat untuk satu laporan. */
    public function show(Request $request, Report $report): never
    {
        $user = $request->user();
        // Laporan ditolak tidak dipublikasikan ke mahasiswa, sama seperti feed laporan.
        if ($report->status === Report::DITOLAK && $user->hasRole(User::MAHASISWA)) {
            abort(404);
        }

        $this->download((new ReportLetterService)->forReport($user, $report));
    }

    /** Surat rekap sesuai filter dialog ekspor. */
    public function rekap(Request $request): never
    {
        $this->download((new ReportLetterService)->forFilters($request->user(), $request->query()));
    }

    private function download(array $data): never
    {
        $dompdf = Pdf::make(view('reports.letter-pdf', $data), 'portrait');
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Serif');
        $dompdf->getCanvas()->page_text(497, 818, 'Halaman {PAGE_NUM} / {PAGE_COUNT}', $font, 7.5, [0.42, 0.45, 0.5]);

        Pdf::download($dompdf, $data['filename']);
    }
}
