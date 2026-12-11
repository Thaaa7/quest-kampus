<?php

namespace App\Controllers;

use App\Services\ReportExportService;
use App\Support\Pdf;
use App\Support\Request;

class ReportExportController
{
    public function pdf(Request $request): never
    {
        $data = (new ReportExportService)->build($request->user(), $request->query());
        $dompdf = Pdf::make(view('reports.export-pdf', $data));

        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $dompdf->getCanvas()->page_text(742, 574, 'Halaman {PAGE_NUM} / {PAGE_COUNT}', $font, 8, [0.39, 0.45, 0.55]);

        Pdf::download($dompdf, $data['meta']['filename_base'].'.pdf');
    }

    public function csv(Request $request): never
    {
        $service = new ReportExportService;
        $data = $service->build($request->user(), $request->query());

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="'.$data['meta']['filename_base'].'.csv"');
        echo $service->toCsvString($data);
        exit;
    }
}
