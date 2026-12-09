<?php

namespace App\Services;

use App\Models\Building;
use App\Models\Report;
use App\Models\Room;
use App\Models\User;
use App\Support\Categories;
use App\Support\Format;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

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

        $query = Report::query()
            ->with(['room.building', 'reporter', 'technician', 'rejector', 'auditor'])
            ->withCount('confirmations');

        if (! $isStaff) {
            $query->whereIn('status', [Report::MENUNGGU, Report::SEDANG_DIKERJAKAN, Report::SELESAI]);
        }

        match ($scope) {
            'belum' => $query->whereIn('status', [Report::MENUNGGU, Report::SEDANG_DIKERJAKAN]),
            'selesai' => $query->where('status', Report::SELESAI),
            'ditolak' => $isStaff ? $query->where('status', Report::DITOLAK) : null,
            default => null,
        };

        if ($period !== 'semua') {
            $query->where('created_at', '>=', now()->subDays((int) $period)->startOfDay());
        }

        if ($building) {
            $query->whereHas('room', fn ($q) => $q->where('building_id', $building->id));
        }

        if ($category !== null) {
            $query->where('category', $category);
        }

        $reports = $query->get();

        $unfixed = $reports
            ->filter(fn (Report $r) => $r->isOpen())
            ->sort(function (Report $a, Report $b): int {
                $urgentCmp = ((int) $b->is_urgent) <=> ((int) $a->is_urgent);
                if ($urgentCmp !== 0) {
                    return $urgentCmp;
                }

                $inProgCmp = ((int) ($b->status === Report::SEDANG_DIKERJAKAN)) <=> ((int) ($a->status === Report::SEDANG_DIKERJAKAN));
                if ($inProgCmp !== 0) {
                    return $inProgCmp;
                }

                $confCmp = $b->confirmationsCount() <=> $a->confirmationsCount();
                if ($confCmp !== 0) {
                    return $confCmp;
                }

                return $a->created_at <=> $b->created_at;
            })
            ->values();

        $fixed = $reports
            ->filter(fn (Report $r) => $r->status === Report::SELESAI)
            ->sortByDesc(fn (Report $r) => [optional($r->resolved_at)->timestamp ?? 0, $r->id])
            ->values();

        $rejected = $isStaff
            ? $reports
                ->filter(fn (Report $r) => $r->status === Report::DITOLAK)
                ->sortByDesc(fn (Report $r) => [optional($r->rejected_at)->timestamp ?? 0, $r->id])
                ->values()
            : collect();

        $total = $reports->count();
        $unfixedTotal = $unfixed->count();
        $fixedTotal = $fixed->count();
        $rejectedTotal = $isStaff ? $rejected->count() : 0;
        $validTotal = $unfixedTotal + $fixedTotal;

        $waiting = $unfixed->where('status', Report::MENUNGGU)->count();
        $inProgress = $unfixed->where('status', Report::SEDANG_DIKERJAKAN)->count();
        $urgentOpen = $unfixed->where('is_urgent', true)->count();
        $fixedWasUrgent = $fixed->where('is_urgent', true)->count();

        $resolvedSeconds = $fixed
            ->filter(fn (Report $r) => $r->resolved_at !== null)
            ->map(fn (Report $r) => $r->ageSeconds())
            ->sort()
            ->values();

        $responseSeconds = $reports
            ->filter(fn (Report $r) => $r->started_at !== null && $r->created_at !== null)
            ->map(fn (Report $r) => (int) $r->created_at->diffInSeconds($r->started_at, true))
            ->values();

        $oldestOpenSeconds = $unfixed->isEmpty()
            ? null
            : (int) $unfixed->max(fn (Report $r) => $r->ageSeconds());

        $roomsTotal = Room::when($building, fn ($q) => $q->where('building_id', $building->id))->count();
        $roomsAffected = $unfixed->pluck('room_id')->unique()->count();

        $summary = [
            'total' => $total,
            'valid_total' => $validTotal,
            'unfixed_total' => $unfixedTotal,
            'waiting' => $waiting,
            'in_progress' => $inProgress,
            'urgent_open' => $urgentOpen,
            'fixed_total' => $fixedTotal,
            'fixed_was_urgent' => $fixedWasUrgent,
            'rejected_total' => $rejectedTotal,
            'completion_rate' => $validTotal > 0 ? round(($fixedTotal / $validTotal) * 100, 1) : 0.0,
            'validity_rate' => $total > 0 ? round(($validTotal / $total) * 100, 1) : 0.0,
            'total_confirmations' => (int) $reports->sum(fn (Report $r) => $r->confirmationsCount()),
            'rooms_total' => $roomsTotal,
            'rooms_affected' => $roomsAffected,
            'median_resolve_seconds' => $resolvedSeconds->isEmpty() ? null : (int) $resolvedSeconds->median(),
            'avg_resolve_seconds' => $resolvedSeconds->isEmpty() ? null : (int) round($resolvedSeconds->avg()),
            'fastest_resolve_seconds' => $resolvedSeconds->isEmpty() ? null : (int) $resolvedSeconds->min(),
            'slowest_resolve_seconds' => $resolvedSeconds->isEmpty() ? null : (int) $resolvedSeconds->max(),
            'avg_response_seconds' => $responseSeconds->isEmpty() ? null : (int) round($responseSeconds->avg()),
            'oldest_open_seconds' => $oldestOpenSeconds,
        ];

        $buildingsList = Building::withCount('rooms')
            ->when($building, fn ($q) => $q->where('id', $building->id))
            ->orderBy('name')
            ->get();

        $byBuilding = $buildingsList->map(function (Building $b) use ($reports, $isStaff) {
            $items = $reports->filter(fn (Report $r) => $r->room?->building_id === $b->id);
            $bUnfixed = $items->filter(fn (Report $r) => $r->isOpen());
            $bFixed = $items->filter(fn (Report $r) => $r->status === Report::SELESAI);
            $bRejected = $isStaff ? $items->filter(fn (Report $r) => $r->status === Report::DITOLAK) : collect();

            $bWait = $bUnfixed->where('status', Report::MENUNGGU)->count();
            $bInProg = $bUnfixed->where('status', Report::SEDANG_DIKERJAKAN)->count();
            $bUrgent = $bUnfixed->where('is_urgent', true)->count();
            $bValid = $bUnfixed->count() + $bFixed->count();

            $bResolvedSec = $bFixed
                ->filter(fn (Report $r) => $r->resolved_at !== null)
                ->map(fn (Report $r) => $r->ageSeconds())
                ->sort()
                ->values();

            return [
                'building' => $b,
                'rooms_count' => (int) $b->rooms_count,
                'affected_rooms' => $bUnfixed->pluck('room_id')->unique()->count(),
                'total' => $items->count(),
                'waiting' => $bWait,
                'in_progress' => $bInProg,
                'unfixed' => $bUnfixed->count(),
                'urgent_open' => $bUrgent,
                'fixed' => $bFixed->count(),
                'rejected' => $bRejected->count(),
                'completion_rate' => $bValid > 0 ? round(($bFixed->count() / $bValid) * 100, 1) : 0.0,
                'median_resolve_seconds' => $bResolvedSec->isEmpty() ? null : (int) $bResolvedSec->median(),
                'condition_label' => $bUrgent > 0 ? 'Mendesak' : ($bUnfixed->isNotEmpty() ? 'Ada Laporan Aktif' : 'Normal'),
            ];
        })->values();

        $byCategory = collect(Categories::ALL)->map(function (array $meta, string $key) use ($reports, $total, $isStaff) {
            $items = $reports->where('category', $key);
            $cUnfixed = $items->filter(fn (Report $r) => $r->isOpen());
            $cFixed = $items->filter(fn (Report $r) => $r->status === Report::SELESAI);
            $cRejected = $isStaff ? $items->filter(fn (Report $r) => $r->status === Report::DITOLAK) : collect();
            $cValid = $cUnfixed->count() + $cFixed->count();

            $cResolvedSec = $cFixed
                ->filter(fn (Report $r) => $r->resolved_at !== null)
                ->map(fn (Report $r) => $r->ageSeconds())
                ->sort()
                ->values();

            return [
                'key' => $key,
                'label' => $meta['label'],
                'total' => $items->count(),
                'unfixed' => $cUnfixed->count(),
                'urgent_open' => $cUnfixed->where('is_urgent', true)->count(),
                'fixed' => $cFixed->count(),
                'rejected' => $cRejected->count(),
                'share_pct' => $total > 0 ? round(($items->count() / $total) * 100, 1) : 0.0,
                'completion_rate' => $cValid > 0 ? round(($cFixed->count() / $cValid) * 100, 1) : 0.0,
                'median_resolve_seconds' => $cResolvedSec->isEmpty() ? null : (int) $cResolvedSec->median(),
            ];
        })->sortByDesc('total')->values();

        $activeRooms = $unfixed
            ->groupBy('room_id')
            ->map(function (Collection $items) {
                /** @var Room $room */
                $room = $items->first()->room;
                $urgentCount = $items->where('is_urgent', true)->count();
                $inProgCount = $items->where('status', Report::SEDANG_DIKERJAKAN)->count();
                $waitCount = $items->where('status', Report::MENUNGGU)->count();

                $catSummary = $items
                    ->groupBy('category')
                    ->map(fn (Collection $catItems, string $catKey) => Categories::short($catKey).' ('.$catItems->count().')')
                    ->values()
                    ->implode(', ');

                return [
                    'room' => $room,
                    'unfixed_count' => $items->count(),
                    'urgent_count' => $urgentCount,
                    'in_progress_count' => $inProgCount,
                    'waiting_count' => $waitCount,
                    'categories_summary' => $catSummary,
                    'oldest_at' => $items->min('created_at'),
                    'condition_label' => $urgentCount > 0 ? 'Mendesak' : 'Ada Laporan Aktif',
                ];
            })
            ->sort(function (array $a, array $b): int {
                $u = $b['urgent_count'] <=> $a['urgent_count'];
                if ($u !== 0) {
                    return $u;
                }

                $c = $b['unfixed_count'] <=> $a['unfixed_count'];
                if ($c !== 0) {
                    return $c;
                }

                return strcmp((string) $a['room']?->code, (string) $b['room']?->code);
            })
            ->values();

        $byTechnician = collect();
        if ($isStaff) {
            $techStats = [];
            foreach ($reports as $report) {
                $handler = $report->status === Report::DITOLAK ? $report->rejector : $report->technician;
                if (! $handler) {
                    continue;
                }
                $tid = $handler->id;
                if (! isset($techStats[$tid])) {
                    $techStats[$tid] = [
                        'name' => $handler->name,
                        'identifier' => $handler->identifier,
                        'in_progress' => 0,
                        'fixed' => 0,
                        'rejected' => 0,
                        'durations' => [],
                    ];
                }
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

            $byTechnician = collect($techStats)->map(function (array $row) {
                $durs = collect($row['durations'])->sort()->values();

                return [
                    'name' => $row['name'],
                    'identifier' => $row['identifier'],
                    'in_progress' => $row['in_progress'],
                    'fixed' => $row['fixed'],
                    'rejected' => $row['rejected'],
                    'median_resolve_seconds' => $durs->isEmpty() ? null : (int) $durs->median(),
                ];
            })->sortByDesc(fn (array $row) => [$row['fixed'], $row['in_progress']])->values();
        }

        $roomConditionMap = [];
        foreach ($unfixed as $r) {
            $rid = $r->room_id;
            if (! isset($roomConditionMap[$rid]) || $r->is_urgent) {
                $roomConditionMap[$rid] = $r->is_urgent ? 'Mendesak' : 'Ada Laporan Aktif';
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

        /** @var Collection<int, Report> $rows */
        $rows = $data['unfixed']->concat($data['fixed']);
        if ($isStaff) {
            $rows = $rows->concat($data['rejected']);
        }

        $fp = fopen('php://temp', 'r+');
        fwrite($fp, "\xEF\xBB\xBF");

        $headers = [
            'Kelompok Status',
            'Status Detail',
            'Prioritas',
        ];
        if ($isStaff) {
            $headers[] = 'Nomor Tiket';
        }
        $headers = array_merge($headers, [
            'Kode Gedung',
            'Gedung',
            'Kode Ruangan',
            'Nama Ruangan',
            'Lantai',
            'Kategori Kerusakan',
            'Deskripsi Kerusakan',
            'Jumlah Konfirmasi',
        ]);
        if ($isStaff) {
            $headers[] = 'Nama Pelapor';
            $headers[] = 'NIM / NIP Pelapor';
            $headers[] = 'Fakultas / Unit Pelapor';
        }
        $headers = array_merge($headers, [
            'Waktu Dilaporkan',
            'Waktu Eskalasi Mendesak',
            'Waktu Mulai Dikerjakan',
            'Waktu Selesai Diperbaiki',
            'Waktu Respon Teknisi',
            'Durasi Perbaikan / Usia Laporan',
            'Teknisi Penangan',
            'Catatan Perbaikan Teknisi',
            'Bukti Foto',
            'Kondisi Ruangan',
        ]);
        if ($isStaff) {
            $headers[] = 'Alasan Penolakan / Bodong';
            $headers[] = 'Penolak & Pemeriksa Audit';
            $headers[] = 'Catatan Audit Admin';
        }

        fputcsv($fp, $headers);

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
            $priorityLabel = $report->is_urgent ? 'Mendesak' : 'Normal';

            $responseDur = ($report->started_at && $report->created_at)
                ? Format::duration((int) $report->created_at->diffInSeconds($report->started_at, true))
                : '-';
            $ageDur = Format::duration($report->ageSeconds());

            $photos = ['Before'];
            if ($report->photo_after) {
                $photos[] = 'After';
            }
            if ($report->photo_rejection) {
                $photos[] = 'Lapangan';
            }

            $roomCond = $roomConditionMap[$report->room_id] ?? 'Normal';
            $floorLabel = $report->room?->floor === null ? 'Non-Lantai' : 'Lantai '.$report->room->floor;

            $line = [
                $groupLabel,
                $statusDetail,
                $priorityLabel,
            ];
            if ($isStaff) {
                $line[] = '#'.$report->number;
            }
            $line = array_merge($line, [
                $report->room?->building?->code ?? '-',
                $report->room?->building?->name ?? '-',
                $report->room?->code ?? '-',
                $report->room?->name ?? '-',
                $floorLabel,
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
                $ageDur,
                $report->technician?->name ?? '-',
                $report->technician_note ?: '-',
                implode(', ', $photos),
                $roomCond,
            ]);
            if ($isStaff) {
                $rejectReason = $report->reject_reason ?: ($report->flagged_reason ?: '-');
                $reviewerParts = [];
                if ($report->rejector) {
                    $reviewerParts[] = 'Ditolak: '.$report->rejector->name.' ('.$this->formatDateTime($report->rejected_at).')';
                }
                if ($report->auditor) {
                    $reviewerParts[] = 'Audit: '.$report->auditor->name.' ('.$this->formatDateTime($report->audited_at).')';
                }
                $line[] = $rejectReason;
                $line[] = $reviewerParts ? implode(' | ', $reviewerParts) : '-';
                $line[] = $report->audit_note ?: '-';
            }

            fputcsv($fp, array_map(fn ($cell) => $this->safeCsvCell((string) $cell), $line));
        }

        rewind($fp);
        $csv = (string) stream_get_contents($fp);
        fclose($fp);

        return $csv;
    }

    private function formatDateTime(?CarbonInterface $at): string
    {
        return $at ? Format::date($at).' '.Format::time($at) : '-';
    }

    private function safeCsvCell(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $first = $value[0];
        if (in_array($first, ['=', '+', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        if ($first === '-' && strlen($value) > 1) {
            return "'".$value;
        }

        return $value;
    }
}
