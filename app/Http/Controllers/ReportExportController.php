<?php

namespace App\Http\Controllers;

use App\Services\ReportExportService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;

class ReportExportController extends Controller
{
    public function pdf(Request $request, ReportExportService $service)
    {
        $data = $service->build($request->user(), $request->query());
        $html = view('reports.export-pdf', $data)->render();

        $options = new Options;
        $options->setIsRemoteEnabled(false);
        $options->setChroot([resource_path('fonts'), public_path()]);
        $options->setFontDir(storage_path('fonts'));
        $options->setFontCache(storage_path('fonts'));
        $options->setDefaultFont('DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $dompdf->getCanvas()->page_text(742, 574, 'Halaman {PAGE_NUM} / {PAGE_COUNT}', $font, 8, [0.39, 0.45, 0.55]);

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$data['meta']['filename_base'].'.pdf"',
        ]);
    }

    public function csv(Request $request, ReportExportService $service)
    {
        $data = $service->build($request->user(), $request->query());
        $csv = $service->toCsvString($data);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$data['meta']['filename_base'].'.csv"',
        ]);
    }
}
