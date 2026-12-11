<?php

namespace App\Services;

use App\Models\Report;
use App\Models\ReportConfirmation;
use App\Models\Room;
use App\Models\User;
use App\Support\PhotoStore;
use App\Support\UploadedFile;
use InvalidArgumentException;

class ReportService
{
    /** Laporan terbuka dengan kategori yang sama di ruangan yang sama. */
    public function findDuplicate(Room $room, string $category): ?Report
    {
        return Report::first('room_id = ? AND category = ? AND '.Report::OPEN.' ORDER BY created_at, id', [$room->id, $category]);
    }

    public function create(User $reporter, Room $room, string $category, string $description, UploadedFile $photo): Report
    {
        $path = PhotoStore::store($photo);

        return transaction(function () use ($reporter, $room, $category, $description, $path) {
            $report = Report::create([
                'room_id' => $room->id,
                'reporter_id' => $reporter->id,
                'category' => $category,
                'description' => $description,
                'photo_before' => $path,
            ]);
            $report->forceFill([
                'number' => sprintf('LP-%s-%04d', $report->created_at->format('ym'), $report->id),
                'status' => Report::MENUNGGU,
                'is_urgent' => false,
            ])->save();

            $this->autoFlag($reporter, $report);

            return $report;
        });
    }

    /** Konfirmasi masalah yang sama. Mengembalikan true bila laporan baru saja naik ke Prioritas Mendesak. */
    public function confirm(User $user, Report $report): bool
    {
        if (! $report->isOpen()) {
            throw new InvalidArgumentException('Laporan ini sudah ditutup.');
        }
        if ($report->reporter_id === $user->id) {
            throw new InvalidArgumentException('Anda pembuat laporan ini, sehingga tidak perlu mengonfirmasi.');
        }

        if (! ReportConfirmation::exists('report_id = ? AND user_id = ?', [$report->id, $user->id])) {
            ReportConfirmation::create(['report_id' => $report->id, 'user_id' => $user->id]);
        }

        return $this->checkUrgent($report);
    }

    public function checkUrgent(Report $report): bool
    {
        if ($report->is_urgent || ! $report->isOpen()) {
            return false;
        }
        if ($report->recentConfirmations() < config('urgent.threshold')) {
            return false;
        }

        $report->forceFill(['is_urgent' => true, 'urgent_at' => now()])->save();

        return true;
    }

    public function start(User $technician, Report $report): void
    {
        if ($report->status !== Report::MENUNGGU) {
            throw new InvalidArgumentException('Laporan ini sudah dikerjakan atau sudah ditutup.');
        }

        $report->forceFill([
            'status' => Report::SEDANG_DIKERJAKAN,
            'technician_id' => $technician->id,
            'started_at' => now(),
        ])->save();
    }

    /** Selesaikan laporan: wajib unggah foto bukti perbaikan (After). */
    public function resolve(User $technician, Report $report, UploadedFile $photoAfter, ?string $note = null): void
    {
        if ($report->status !== Report::SEDANG_DIKERJAKAN) {
            throw new InvalidArgumentException('Mulai pengerjaan terlebih dahulu sebelum menyelesaikan laporan.');
        }

        $path = PhotoStore::store($photoAfter);

        $report->forceFill([
            'status' => Report::SELESAI,
            'photo_after' => $path,
            'resolved_at' => now(),
            'technician_id' => $report->technician_id ?? $technician->id,
            'technician_note' => $note,
            'flagged_at' => null,
        ])->save();
    }

    /** Teknisi menutup langsung laporan bodong / tidak valid tanpa menunggu persetujuan admin. */
    public function rejectByTechnician(User $technician, Report $report, string $reason, ?string $note = null, ?UploadedFile $photoRejection = null): void
    {
        if (! $report->isOpen()) {
            throw new InvalidArgumentException('Laporan yang sudah selesai atau ditolak tidak dapat ditutup lagi.');
        }

        $photoPath = $photoRejection ? PhotoStore::store($photoRejection) : null;

        $report->forceFill([
            'status' => Report::DITOLAK,
            'rejected_by' => $technician->id,
            'rejected_at' => now(),
            'reject_reason' => $reason,
            'technician_note' => $note ?? $report->technician_note,
            'photo_rejection' => $photoPath ?? $report->photo_rejection,
            'flagged_at' => null,
        ])->save();
    }

    /** Admin menolak laporan aktif yang terbukti spam / tidak valid. */
    public function rejectByAdmin(User $admin, Report $report, string $reason, ?string $note = null): void
    {
        if (! $report->isOpen()) {
            throw new InvalidArgumentException('Laporan yang sudah selesai atau ditolak tidak bisa ditolak lagi.');
        }

        $report->forceFill([
            'status' => Report::DITOLAK,
            'rejected_by' => $admin->id,
            'rejected_at' => now(),
            'reject_reason' => $reason,
            'audited_by' => $admin->id,
            'audited_at' => now(),
            'audit_note' => $note,
            'flagged_at' => null,
        ])->save();
    }

    /** Admin memulihkan laporan ditolak kembali ke status Menunggu agar masuk antrean teknisi. */
    public function restoreByAdmin(User $admin, Report $report, ?string $note = null): void
    {
        if ($report->status !== Report::DITOLAK) {
            throw new InvalidArgumentException('Hanya laporan berstatus ditolak yang dapat dipulihkan.');
        }

        $report->forceFill([
            'status' => Report::MENUNGGU,
            'rejected_by' => null,
            'rejected_at' => null,
            'reject_reason' => null,
            'started_at' => null,
            'technician_id' => null,
            'flagged_at' => null,
            'audited_by' => $admin->id,
            'audited_at' => now(),
            'audit_note' => $note,
        ])->save();
    }

    private function autoFlag(User $reporter, Report $report): void
    {
        $rule = config('auto_flag');
        $since = now()->modify("-{$rule['window_minutes']} minutes")->format('Y-m-d H:i:s');
        $recent = Report::count('reporter_id = ? AND created_at >= ?', [$reporter->id, $since]);

        if ($recent >= $rule['max_reports']) {
            $report->forceFill([
                'flagged_reason' => "{$recent} laporan dari akun yang sama dalam {$rule['window_minutes']} menit",
                'flagged_at' => now(),
            ])->save();
        }
    }
}
