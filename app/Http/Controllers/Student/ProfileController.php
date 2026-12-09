<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\CertificateService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $validReports = $user->validReportsCount();
        $activeReports = $user->activeReportsCount();
        $confirmationsCount = $user->confirmations()->count();
        $certificates = $user->certificates()->get()->keyBy('tier');
        $certificateTypes = collect(config('laporfasilitas.certificates'));

        return view('student.profile', [
            'user' => $user,
            'certificates' => $certificates,
            'certificateTypes' => $certificateTypes,
            'validReports' => $validReports,
            'activeReports' => $activeReports,
            'confirmationsCount' => $confirmationsCount,
        ]);
    }

    public function claim(Request $request, string $tier, CertificateService $service)
    {
        try {
            $certificate = $service->claim($request->user(), $tier);
        } catch (InvalidArgumentException $e) {
            return redirect()->route('profile')->with('error', $e->getMessage());
        }

        return redirect()->route('profile')->with('status', "E-sertifikat berhasil diterbitkan dengan nomor seri {$certificate->serial}.");
    }
}
