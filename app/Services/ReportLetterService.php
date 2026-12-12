<?php

namespace App\Services;

use App\Models\Report;
use App\Models\User;
use App\Support\Format;
use App\Support\PhotoStore;

/** Data untuk Surat Laporan Sarpras: satu laporan, atau rekap sesuai filter ekspor. */
class ReportLetterService
{
    private const ROMAN = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    public function forReport(User $user, Report $report): array
    {
        $room = $report->room;

        return $this->build($user, [$report], [
            'number' => sprintf('LFK-%04d', $report->id),
            'period' => Format::longDate($report->created_at),
            'scope' => $room->building->name.' - '.$room->name.' ('.$room->code.')',
            'type' => 'Laporan Tunggal Penanganan Fasilitas',
        ]);
    }

    /** Rekap memakai filter yang sama dengan ekspor PDF/CSV (periode, gedung, kategori, cakupan). */
    public function forFilters(User $user, array $input): array
    {
        $data = (new ReportExportService)->build($user, $input);
        $meta = $data['meta'];

        // Surat resmi hanya memuat laporan valid (tanpa laporan ditolak).
        $reports = array_merge($data['fixed'], $data['unfixed']);
        usort($reports, fn (Report $a, Report $b) => [$a->created_at, $a->id] <=> [$b->created_at, $b->id]);

        $period = $meta['period_key'] === 'semua'
            ? ($reports ? Format::longDate($reports[0]->created_at).' s.d. '.Format::longDate(now()) : 's.d. '.Format::longDate(now()))
            : Format::longDate(today()->modify('-'.(int) $meta['period_key'].' days')).' s.d. '.Format::longDate(now());

        return $this->build($user, $reports, [
            'number' => 'LFK-R'.now()->format('ymdHi'),
            'period' => $period,
            'scope' => $meta['building_label'].' · '.$meta['category_label'],
            'type' => 'Rekapitulasi Periodik Penanganan Fasilitas',
        ]);
    }

    private function build(User $user, array $reports, array $head): array
    {
        $now = now();
        $number = $head['number'].'/'.config('letter.code').'/'.self::ROMAN[$now->format('n') - 1].'/'.$now->format('Y');

        $rows = array_map(fn (Report $r) => $this->row($r), $reports);

        // Penanda tangan: teknisi yang paling banyak menangani laporan di surat ini, dan admin aktif pertama.
        $techCounts = array_count_values(array_filter(array_map(fn (Report $r) => $r->technician_id, $reports)));
        arsort($techCounts);
        $technician = $techCounts ? User::find(array_key_first($techCounts)) : null;
        $technician ??= User::first("role = 'teknisi' AND is_active = 1 ORDER BY id");
        $admin = User::first("role = 'admin' AND is_active = 1 ORDER BY id");

        $qr = fn (string $who) => QrCode::dataUri("Surat {$number}\nDisahkan: {$who}\nLapor Fasilitas Kampus · FTK Undiksha\nDiunduh: ".Format::date($now).' '.Format::time($now), 120);

        return [
            'number' => $number,
            'date' => Format::longDate($now),
            'recipient' => config('letter.recipient'),
            'period' => $head['period'],
            'scope' => $head['scope'],
            'type' => $head['type'],
            'total' => count($reports),
            'total_fixed' => count(array_filter($reports, fn (Report $r) => $r->status === Report::SELESAI)),
            'downloader' => ['name' => $user->name, 'role' => $user->roleLabel(), 'id' => $user->identifier],
            'downloaded_at' => Format::date($now).' '.Format::time($now),
            'rows' => $rows,
            'signers' => [
                'technician' => $technician ? ['name' => $technician->name, 'id' => $technician->identifier, 'qr' => $qr($technician->name.' (Teknisi Pelaksana)')] : null,
                'admin' => $admin ? ['name' => $admin->name, 'id' => $admin->identifier, 'qr' => $qr($admin->name.' (Administrator Sistem)')] : null,
                'vice_dean' => config('letter.vice_dean_name')
                    ? ['name' => config('letter.vice_dean_name'), 'id' => config('letter.vice_dean_nip'), 'qr' => $qr(config('letter.vice_dean_name').' (Wakil Dekan II)')]
                    : null,
            ],
            'letterhead' => config('letter.letterhead'),
            'logo_left' => public_path('images/logo/undiksha.png'),
            'logo_right' => public_path('images/logo/bem-ftk.png'),
            'filename' => 'surat-laporan-sarpras-'.$now->format('Y-m-d').'.pdf',
        ];
    }

    private function row(Report $r): array
    {
        $room = $r->room;
        $action = match ($r->status) {
            Report::SELESAI => $r->technician_note ?: 'Perbaikan telah diselesaikan.',
            Report::SEDANG_DIKERJAKAN => 'Sedang dalam proses penanganan teknisi di lapangan.',
            default => 'Menunggu penanganan teknisi.',
        };

        return [
            'ticket' => '#'.$r->number,
            'qr_code' => $room->code,
            'building' => $room->building->name,
            'room' => $room->name,
            'item' => $r->categoryLabel(),
            'damage' => $r->description,
            'action' => $action,
            'technician' => $r->technician?->name ?? '-',
            'reporter' => $r->reporter?->name ?? '-',
            'reported_at' => Format::date($r->created_at).' '.Format::time($r->created_at),
            'resolved_at' => $r->resolved_at ? Format::date($r->resolved_at).' '.Format::time($r->resolved_at) : null,
            'status' => match ($r->status) {
                Report::SELESAI => 'Selesai Diperbaiki',
                Report::SEDANG_DIKERJAKAN => 'Sedang Dikerjakan',
                default => 'Menunggu Penanganan',
            },
            'photo_before' => PhotoStore::dataUri($r->photo_before),
            'photo_after' => PhotoStore::dataUri($r->photo_after),
        ];
    }
}
