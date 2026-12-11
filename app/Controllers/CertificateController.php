<?php

namespace App\Controllers;

use App\Models\Certificate;
use App\Models\User;
use App\Services\QrCode;
use App\Support\Pdf;
use App\Support\Request;

class CertificateController
{
    public function verify(Request $request): string
    {
        if ($serial = trim((string) $request->query('seri'))) {
            redirect(route('verify.show', strtoupper($serial)));
        }

        return view('verify.show', ['serial' => null, 'certificate' => null]);
    }

    public function verifySerial(Request $request, string $serial): string
    {
        $serial = strtoupper(trim($serial));

        return view('verify.show', ['serial' => $serial, 'certificate' => Certificate::first('serial = ?', [$serial])]);
    }

    public function pdf(Request $request, Certificate $certificate): never
    {
        $user = $request->user();
        if ($certificate->user_id !== $user->id && ! $user->hasRole(User::ADMIN)) {
            abort(403);
        }

        $html = view('certificate.pdf', [
            'certificate' => $certificate,
            'info' => $certificate->info(),
            'qr' => QrCode::dataUri($certificate->verifyUrl(), 240),
        ]);

        Pdf::download(Pdf::make($html), $certificate->serial.'.pdf');
    }
}
