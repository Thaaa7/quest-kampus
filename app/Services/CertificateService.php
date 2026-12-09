<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CertificateService
{
    public function claim(User $user, string $key): Certificate
    {
        $info = config("laporfasilitas.certificates.{$key}");
        if (! $info) {
            throw new InvalidArgumentException('Jenis e-sertifikat tidak dikenal.');
        }

        $validCount = $user->validReportsCount();
        if ($validCount < $info['min_valid_reports']) {
            throw new InvalidArgumentException(
                "{$info['name']} memerlukan minimal {$info['min_valid_reports']} laporan valid selesai (saat ini {$validCount})."
            );
        }

        return DB::transaction(function () use ($user, $key, $info, $validCount) {
            $existing = $user->certificates()->where('tier', $key)->first();
            if ($existing) {
                return $existing;
            }

            $certificate = Certificate::create([
                'user_id' => $user->id,
                'tier' => $key,
                'serial' => 'TMP-'.uniqid(),
                'valid_reports' => $validCount,
                'issued_at' => now(),
            ]);
            $certificate->serial = sprintf('LFK-%s-%s-%06d', $info['code'], now()->format('Y'), $certificate->id);
            $certificate->save();

            return $certificate;
        });
    }
}
