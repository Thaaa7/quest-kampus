<?php

namespace App\Services;

use App\Models\Building;
use App\Models\Report;
use App\Models\Room;
use App\Models\User;
use App\Support\Categories;
use App\Support\Format;
use DateTimeInterface;

class ReportExportService
{
    public const PERIODS = [
        'semua' => 'Semua Waktu (Lengkap)',
        '7' => '7 Hari Terakhir',
        '30' => '30 Hari Terakhir',
        '90' => '90 Hari Terakhir',
    ];

    public const SCOPES = [
        'semua' => 'Semua (Belum & Sudah Diperbaiki)',
        'belum' => 'Belum Diperbaiki (Aktif)',
        'selesai' => 'Sudah Diperbaiki (Selesai)',
        'ditolak' => 'Ditolak / Tidak Valid (Bodong)',
    ];

    public function build(User $user, array $input = []): array
    {
        $isStaff = $user->hasRole(User::ADMIN) || $user->hasRole(User::TEKNISI);

        $period = (string) ($input['periode'] ?? 'semua');
        if (! array_key_exists($period, self::PERIODS)) {
            $period = 'semua';
        }

        $buildingId = isset($input['gedung']) && is_numeric($input['gedung']) && (int) $input['gedung'] > 0
            ? (int) $input['gedung']
            : null;
        $building = $buildingId ? Building::find($buildingId) : null;

        $category = isset($input['kategori']) && in_array($input['kategori'], Categories::keys(), true)
            ? (string) $input['kategori']
            : null;

        $scope = (string) ($input['cakupan'] ?? 'semua');
        if (! array_key_exists($scope, self::SCOPES) || (! $isStaff && $scope === 'ditolak')) {
            $scope = 'semua';
        }

        $where = ['1 = 1'];
        $params = [];
        if (! $isStaff) {
            $where[] = "reports.status IN ('menunggu', 'sedang_dikerjakan', 'selesai')";
        }
        match ($scope) {
            'belum' => $where[] = Report::OPEN,
            'selesai' => $where[] = "reports.status = 'selesai'",
            'ditolak' => $where[] = "reports.status = 'ditolak'",
            default => null,
        };
        if ($period !== 'semua') {
            $where[] = 'reports.created_at >= ?';
            $params[] = today()->modify('-'.(int) $period.' days')->format('Y-m-d H:i:s');
        }
        if ($building) {
            $where[] = 'reports.room_id IN (SELECT id FROM rooms WHERE building_id = ?)';
            $params[] = $building->id;
        }
        if ($category !== null) {
            $where[] = 'reports.category = ?';
            $params[] = $category;
        }

        $reports = Report::where(implode(' AND ', $where).' ORDER BY reports.id', $params);

        $unfixed = array_values(array_filter($reports, fn (Report $r) => $r->isOpen()));
        usort($unfixed, function (Report $a, Report $b): int {
            return [(int) $b->is_urgent, (int) ($b->status === Report::SEDANG_DIKERJAKAN), $b->confirmationsCount(), $a->created_at]
                <=> [(int) $a->is_urgent, (int) ($a->status === Report::SEDANG_DIKERJAKAN), $a->confirmationsCount(), $b->created_at];
        });

        $fixed = array_values(array_filter($reports, fn (Report $r) => $r->status === Report::SELESAI));
        usort($fixed, fn (Report $a, Report $b) => [$b->resolved_at?->getTimestamp() ?? 0, $b->id] <=> [$a->resolved_at?->getTimestamp() ?? 0, $a->id]);

        $rejected = [];
        if ($isStaff) {
            $rejected = array_values(array_filter($reports, fn (Report $r) => $r->status === Report::DITOLAK));
            usort($rejected, fn (Report $a, Report $b) => [$b->rejected_at?->getTimestamp() ?? 0, $b->id] <=> [$a->rejected_at?->getTimestamp() ?? 0, $a->id]);
        }

        $count = fn (array $items, callable $fn) => count(array_filter($items, $fn));
        $ages = fn (array $items) => array_map(fn (Report $r) => $r->ageSeconds(), array_filter($items, fn (Report $r) => $r->resolved_at !== null));
        $medianInt = fn (array $values) => $values ? (int) median($values) : null;

        $total = count($reports);
        $unfixedTotal = count($unfixed);
        $fixedTotal = count($fixed);
        $rejectedTotal = $isStaff ? count($rejected) : 0;
        $validTotal = $unfixedTotal + $fixedTotal;

        $resolvedSeconds = $ages($fixed);
        $responseSeconds = array_map(
            fn (Report $r) => seconds_between($r->created_at, $r->started_at),
            array_filter($reports, fn (Report $r) => $r->started_at !== null && $r->created_at !== null),
        );

        $roomsTotal = $building ? Room::count('building_id = ?', [$building->id]) : Room::count();

        $summary = [
            'total' => $total,
            'valid_total' => $validTotal,
            'unfixed_total' => $unfixedTotal,
            'waiting' => $count($unfixed, fn (Report $r) => $r->status === Report::MENUNGGU),
            'in_progress' => $count($unfixed, fn (Report $r) => $r->status === Report::SEDANG_DIKERJAKAN),
            'urgent_open' => $count($unfixed, fn (Report $r) => $r->is_urgent),
            'fixed_total' => $fixedTotal,
            'fixed_was_urgent' => $count($fixed, fn (Report $r) => $r->is_urgent),
            'rejected_total' => $rejectedTotal,
            'completion_rate' => $validTotal > 0 ? round(($fixedTotal / $validTotal) * 100, 1) : 0.0,
            'validity_rate' => $total > 0 ? round(($validTotal / $total) * 100, 1) : 0.0,
            'total_confirmations' => array_sum(array_map(fn (Report $r) => $r->confirmationsCount(), $reports)),
            'rooms_total' => $roomsTotal,
            'rooms_affected' => count(array_unique(array_map(fn (Report $r) => $r->room_id, $unfixed))),
            'median_resolve_seconds' => $medianInt($resolvedSeconds),
            'avg_resolve_seconds' => $resolvedSeconds ? (int) round(array_sum($resolvedSeconds) / count($resolvedSeconds)) : null,
            'fastest_resolve_seconds' => $resolvedSeconds ? min($resolvedSeconds) : null,
            'slowest_resolve_seconds' => $resolvedSeconds ? max($resolvedSeconds) : null,
            'avg_response_seconds' => $responseSeconds ? (int) round(array_sum($responseSeconds) / count($responseSeconds)) : null,
            'oldest_open_seconds' => $unfixed ? max(array_map(fn (Report $r) => $r->ageSeconds(), $unfixed)) : null,
        ];

        $buildingsList = $building
            ? array_values(array_filter(Building::withRoomsCount(), fn (Building $b) => $b->id === $building->id))
            : Building::withRoomsCount();

        $byBuilding = array_map(function (Building $b) use ($reports, $isStaff, $count, $ages, $medianInt) {
            $items = array_filter($reports, fn (Report $r) => $r->room?->building_id === $b->id);
            $bUnfixed = array_filter($items, fn (Report $r) => $r->isOpen());
            $bFixed = array_filter($items, fn (Report $r) => $r->status === Report::SELESAI);
            $bRejected = $isStaff ? $count($items, fn (Report $r) => $r->status === Report::DITOLAK) : 0;
            $bUrgent = $count($bUnfixed, fn (Report $r) => $r->is_urgent);
            $bValid = count($bUnfixed) + count($bFixed);

            return [
                'building' => $b,
                'rooms_count' => (int) $b->rooms_count,
                'affected_rooms' => count(array_unique(array_map(fn (Report $r) => $r->room_id, $bUnfixed))),
                'total' => count($items),
                'waiting' => $count($bUnfixed, fn (Report $r) => $r->status === Report::MENUNGGU),
                'in_progress' => $count($bUnfixed, fn (Report $r) => $r->status === Report::SEDANG_DIKERJAKAN),
                'unfixed' => count($bUnfixed),
                'urgent_open' => $bUrgent,
                'fixed' => count($bFixed),
                'rejected' => $bRejected,
                'completion_rate' => $bValid > 0 ? round((count($bFixed) / $bValid) * 100, 1) : 0.0,
                'median_resolve_seconds' => $medianInt($ages($bFixed)),
                'condition_label' => $bUrgent > 0 ? 'Mendesak' : ($bUnfixed ? 'Ada Laporan Aktif' : 'Normal'),
            ];
        }, $buildingsList);

        $byCategory = [];
        foreach (Categories::ALL as $key => $meta) {
            $items = array_filter($reports, fn (Report $r) => $r->category === $key);
            $cUnfixed = array_filter($items, fn (Report $r) => $r->isOpen());
            $cFixed = array_filter($items, fn (Report $r) => $r->status === Report::SELESAI);
            $cValid = count($cUnfixed) + count($cFixed);

            $byCategory[] = [
                'key' => $key,
                'label' => $meta['label'],
                'total' => count($items),
                'unfixed' => count($cUnfixed),
                'urgent_open' => $count($cUnfixed, fn (Report $r) => $r->is_urgent),
                'fixed' => count($cFixed),
                'rejected' => $isStaff ? $count($items, fn (Report $r) => $r->status === Report::DITOLAK) : 0,
                'share_pct' => $total > 0 ? round((count($items) / $total) * 100, 1) : 0.0,
                'completion_rate' => $cValid > 0 ? round((count($cFixed) / $cValid) * 100, 1) : 0.0,
                'median_resolve_seconds' => $medianInt($ages($cFixed)),
            ];
        }
        usort($byCategory, fn ($a, $b) => $b['total'] <=> $a['total']);

        $groups = [];
        foreach ($unfixed as $r) {
            $groups[$r->room_id][] = $r;
        }
        $activeRooms = [];
        foreach ($groups as $items) {
            $urgentCount = $count($items, fn (Report $r) => $r->is_urgent);
            $byCat = [];
            foreach ($items as $r) {
                $byCat[$r->category] = ($byCat[$r->category] ?? 0) + 1;
            }
            $catSummary = implode(', ', array_map(fn ($k, $n) => Categories::short($k).' ('.$n.')', array_keys($byCat), $byCat));

            $activeRooms[] = [
                'room' => $items[0]->room,
                'unfixed_count' => count($items),
                'urgent_count' => $urgentCount,
                'in_progress_count' => $count($items, fn (Report $r) => $r->status === Report::SEDANG_DIKERJAKAN),
                'waiting_count' => $count($items, fn (Report $r) => $r->status === Report::MENUNGGU),
                'categories_summary' => $catSummary,
                'oldest_at' => min(array_map(fn (Report $r) => $r->created_at, $items)),
                'condition_label' => $urgentCount > 0 ? 'Mendesak' : 'Ada Laporan Aktif',
            ];
        }
        usort($activeRooms, fn ($a, $b) => [$b['urgent_count'], $b['unfixed_count'], (string) $a['room']?->code]
            <=> [$a['urgent_count'], $a['unfixed_count'], (string) $b['room']?->code]);

        $byTechnician = [];
        if ($isStaff) {
            $techStats = [];
            foreach ($reports as $report) {
                $handler = $report->status === Report::DITOLAK ? $report->rejector : $report->technician;
                if (! $handler) {
                    continue;
                }
                $tid = $handler->id;
                $techStats[$tid] ??= ['name' => $handler->name, 'identifier' => $handler->identifier, 'in_progress' => 0, 'fixed' => 0, 'rejected' => 0, 'durations' => []];
                if ($report->status === Report::SEDANG_DIKERJAKAN) {
                    $techStats[$tid]['in_progress']++;
                } elseif ($report->status === Report::SELESAI) {
                    $techStats[$tid]['fixed']++;
                    if ($report->resolved_at !== null) {
                        $techStats[$tid]['durations'][] = $report->ageSeconds();
                    }
                } elseif ($report->status === Report::DITOLAK) {
                    $techStats[$tid]['rejected']++;
                }
            }

            foreach ($techStats as $row) {
                $byTechnician[] = [
                    'name' => $row['name'],
                    'identifier' => $row['identifier'],
                    'in_progress' => $row['in_progress'],
                    'fixed' => $row['fixed'],
                    'rejected' => $row['rejected'],
                    'median_resolve_seconds' => $medianInt($row['durations']),
                ];
            }
            usort($byTechnician, fn ($a, $b) => [$b['fixed'], $b['in_progress']] <=> [$a['fixed'], $a['in_progress']]);
        }

        $roomConditionMap = [];
        foreach ($unfixed as $r) {
            if (! isset($roomConditionMap[$r->room_id]) || $r->is_urgent) {
                $roomConditionMap[$r->room_id] = $r->is_urgent ? 'Mendesak' : 'Ada Laporan Aktif';
            }
        }

        $meta = [
            'generated_at' => now(),
            'generated_by_name' => $user->name,
            'generated_by_role' => $user->roleLabel(),
            'is_staff' => $isStaff,
            'period_key' => $period,
            'period_label' => self::PERIODS[$period],
            'building_label' => $building ? $building->name : 'Semua Gedung (FTK)',
            'category_label' => $category !== null ? Categories::label($category) : 'Semua Kategori',
            'scope_key' => $scope,
            'scope_label' => self::SCOPES[$scope],
            'filename_base' => 'rekap-laporan-fasilitas-'.now()->format('Y-m-d'),
            'room_condition_map' => $roomConditionMap,
        ];

        return [
            'meta' => $meta,
            'summary' => $summary,
            'by_building' => $byBuilding,
            'by_category' => $byCategory,
            'active_rooms' => $activeRooms,
            'by_technician' => $byTechnician,
            'unfixed' => $unfixed,
            'fixed' => $fixed,
            'rejected' => $rejected,
        ];
    }

    public function toCsvString(array $data): string
    {
        $isStaff = (bool) $data['meta']['is_staff'];
        $roomConditionMap = $data['meta']['room_condition_map'] ?? [];

        $rows = array_merge($data['unfixed'], $data['fixed'], $isStaff ? $data['rejected'] : []);

        $fp = fopen('php://temp', 'r+');
        fwrite($fp, "\xEF\xBB\xBF");

        $headers = ['Kelompok Status', 'Status Detail', 'Prioritas'];
        if ($isStaff) {
            $headers[] = 'Nomor Tiket';
        }
        $headers = array_merge($headers, [
            'Kode Gedung', 'Gedung', 'Kode Ruangan', 'Nama Ruangan', 'Lantai',
            'Kategori Kerusakan', 'Deskripsi Kerusakan', 'Jumlah Konfirmasi',
        ]);
        if ($isStaff) {
            array_push($headers, 'Nama Pelapor', 'NIM / NIP Pelapor', 'Fakultas / Unit Pelapor');
        }
        $headers = array_merge($headers, [
            'Waktu Dilaporkan', 'Waktu Eskalasi Mendesak', 'Waktu Mulai Dikerjakan', 'Waktu Selesai Diperbaiki',
            'Waktu Respon Teknisi', 'Durasi Perbaikan / Usia Laporan', 'Teknisi Penangan',
            'Catatan Perbaikan Teknisi', 'Bukti Foto', 'Kondisi Ruangan',
        ]);
        if ($isStaff) {
            array_push($headers, 'Alasan Penolakan / Bodong', 'Penolak & Pemeriksa Audit', 'Catatan Audit Admin');
        }

        fputcsv($fp, $headers, escape: '\\');

        foreach ($rows as $report) {
            $groupLabel = match (true) {
                $report->status === Report::SELESAI => 'Sudah Diperbaiki',
                $report->status === Report::DITOLAK => 'Ditolak / Tidak Valid',
                default => 'Belum Diperbaiki',
            };
            $statusDetail = match ($report->status) {
                Report::SEDANG_DIKERJAKAN => 'Sedang Dikerjakan',
                Report::SELESAI => 'Selesai Diperbaiki',
                Report::DITOLAK => 'Ditolak / Bodong',
                default => 'Menunggu Penanganan',
            };

            $responseDur = ($report->started_at && $report->created_at)
                ? Format::duration(seconds_between($report->created_at, $report->started_at))
                : '-';

            $photos = ['Before'];
            if ($report->photo_after) {
                $photos[] = 'After';
            }
            if ($report->photo_rejection) {
                $photos[] = 'Lapangan';
            }

            $room = $report->room;
            $line = [$groupLabel, $statusDetail, $report->is_urgent ? 'Mendesak' : 'Normal'];
            if ($isStaff) {
                $line[] = '#'.$report->number;
            }
            $line = array_merge($line, [
                $room?->building?->code ?? '-',
                $room?->building?->name ?? '-',
                $room?->code ?? '-',
                $room?->name ?? '-',
                $room?->floor === null ? 'Non-Lantai' : 'Lantai '.$room->floor,
                $report->categoryLabel(),
                $report->description,
                (string) $report->confirmationsCount(),
            ]);
            if ($isStaff) {
                $line[] = $report->reporter?->name ?? '-';
                $line[] = $report->reporter?->identifier ?? '-';
                $line[] = $report->reporter?->faculty ?: '-';
            }
            $line = array_merge($line, [
                $this->formatDateTime($report->created_at),
                $this->formatDateTime($report->urgent_at),
                $this->formatDateTime($report->started_at),
                $this->formatDateTime($report->resolved_at),
                $responseDur,
                Format::duration($report->ageSeconds()),
                $report->technician?->name ?? '-',
                $report->technician_note ?: '-',
                implode(', ', $photos),
                $roomConditionMap[$report->room_id] ?? 'Normal',
            ]);
            if ($isStaff) {
                $reviewerParts = [];
                if ($report->rejector) {
                    $reviewerParts[] = 'Ditolak: '.$report->rejector->name.' ('.$this->formatDateTime($report->rejected_at).')';
                }
                if ($report->auditor) {
                    $reviewerParts[] = 'Audit: '.$report->auditor->name.' ('.$this->formatDateTime($report->audited_at).')';
                }
                $line[] = $report->reject_reason ?: ($report->flagged_reason ?: '-');
                $line[] = $reviewerParts ? implode(' | ', $reviewerParts) : '-';
                $line[] = $report->audit_note ?: '-';
            }

            fputcsv($fp, array_map(fn ($cell) => $this->safeCsvCell((string) $cell), $line), escape: '\\');
        }

        rewind($fp);
        $csv = (string) stream_get_contents($fp);
        fclose($fp);

        return $csv;
    }

    private function formatDateTime(?DateTimeInterface $at): string
    {
        return $at ? Format::date($at).' '.Format::time($at) : '-';
    }

    /** Cegah formula injection saat CSV dibuka di Excel. */
    private function safeCsvCell(string $value): string
    {
        if ($value === '') {
            return '';
        }
        $first = $value[0];
        if (in_array($first, ['=', '+', '@', "\t", "\r"], true) || ($first === '-' && strlen($value) > 1)) {
            return "'".$value;
        }

        return $value;
    }
}
