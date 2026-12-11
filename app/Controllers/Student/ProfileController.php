<?php

namespace App\Controllers\Student;

use App\Services\CertificateService;
use App\Support\Request;
use InvalidArgumentException;

class ProfileController
{
    public function show(Request $request): string
    {
        $user = $request->user();

        return view('student.profile', [
            'user' => $user,
            'certificates' => $user->certificatesByTier(),
            'certificateTypes' => config('certificates'),
            'validReports' => $user->validReportsCount(),
            'activeReports' => $user->activeReportsCount(),
            'confirmationsCount' => $user->confirmationsCount(),
        ]);
    }

    public function claim(Request $request, string $tier): never
    {
        try {
            $certificate = (new CertificateService)->claim($request->user(), $tier);
        } catch (InvalidArgumentException $e) {
            redirect(route('profile'), ['error' => $e->getMessage()]);
        }

        redirect(route('profile'), ['status' => "E-sertifikat berhasil diterbitkan dengan nomor seri {$certificate->serial}."]);
    }
}
