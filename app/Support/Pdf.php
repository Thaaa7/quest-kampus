<?php

namespace App\Support;

use Dompdf\Dompdf;
use Dompdf\Options;

/** Ubah HTML menjadi PDF A4 (bawaan lanskap) dengan dompdf. */
class Pdf
{
    public static function make(string $html, string $orientation = 'landscape'): Dompdf
    {
        $fontDir = storage_path('fonts');
        if (! is_dir($fontDir)) {
            mkdir($fontDir, 0775, true);
        }

        $options = new Options;
        $options->setIsRemoteEnabled(false);
        $options->setChroot([resource_path('fonts'), public_path()]);
        $options->setFontDir($fontDir);
        $options->setFontCache($fontDir);
        $options->setDefaultFont('DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', $orientation);
        $dompdf->render();

        return $dompdf;
    }

    public static function download(Dompdf $dompdf, string $filename): never
    {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="'.$filename.'"');
        echo $dompdf->output();
        exit;
    }
}
