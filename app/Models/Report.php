<?php

namespace App\Models;

use App\Support\Categories;

class Report extends Model
{
    protected const TABLE = 'reports';

    protected const FILLABLE = ['room_id', 'reporter_id', 'category', 'description', 'photo_before'];

    protected const CASTS = ['is_urgent' => 'bool', 'rejected_by' => 'int', 'audited_by' => 'int'];

    public const MENUNGGU = 'menunggu';

    public const SEDANG_DIKERJAKAN = 'sedang_dikerjakan';

    public const SELESAI = 'selesai';

    public const DITOLAK = 'ditolak';

    /** Potongan WHERE untuk laporan yang belum selesai dan belum ditolak. */
    public const OPEN = "reports.status IN ('menunggu', 'sedang_dikerjakan')";

    /** Setiap SELECT laporan ikut menghitung jumlah konfirmasi. */
    protected static function baseSelect(): string
    {
        return 'SELECT reports.*, (SELECT COUNT(*) FROM report_confirmations rc WHERE rc.report_id = reports.id) AS confirmations_count FROM reports';
    }

    /**
     * Potongan WHERE untuk filter daftar laporan: gedung, kategori, prioritas, dan pencarian.
     * @return array{0: string, 1: array} [sql, params]
     */
    public static function filters(?int $building, ?string $category, ?string $priority, string $search): array
    {
        $sql = ['1 = 1'];
        $params = [];
        if ($building) {
            $sql[] = 'reports.room_id IN (SELECT id FROM rooms WHERE building_id = ?)';
            $params[] = $building;
        }
        if ($category) {
            $sql[] = 'reports.category = ?';
            $params[] = $category;
        }
        if ($priority === 'mendesak') {
            $sql[] = 'reports.is_urgent = 1';
        } elseif ($priority === 'normal') {
            $sql[] = 'reports.is_urgent = 0';
        }
        if ($search !== '') {
            $like = '%'.$search.'%';
            $l = like();
            $sql[] = "(reports.number {$l} ? OR reports.description {$l} ? OR reports.room_id IN (SELECT id FROM rooms WHERE code {$l} ? OR name {$l} ?))";
            array_push($params, $like, $like, $like, $like);
        }

        return [implode(' AND ', $sql), $params];
    }

    /** Daftar laporan berhalaman. */
    public static function paginate(string $where, array $params, string $orderBy, int $perPage): \App\Support\Paginator
    {
        return \App\Support\Paginator::make(
            static::count($where, $params),
            $perPage,
            fn (int $limit, int $offset) => static::where("{$where} ORDER BY {$orderBy} LIMIT {$limit} OFFSET {$offset}", $params),
        );
    }

    public static function findByNumber(string $number): ?self
    {
        return static::first('reports.number = ?', [$number]);
    }

    public function routeKey(): string
    {
        return (string) $this->number;
    }

    public function room(): ?Room
    {
        return Room::find($this->room_id);
    }

    public function reporter(): ?User
    {
        return User::find($this->reporter_id);
    }

    public function technician(): ?User
    {
        return User::find($this->technician_id);
    }

    public function rejector(): ?User
    {
        return User::find($this->rejected_by);
    }

    public function auditor(): ?User
    {
        return User::find($this->audited_by);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [self::MENUNGGU, self::SEDANG_DIKERJAKAN], true);
    }

    /** Kunci cap status yang dipakai komponen stamp. */
    public function stamp(): string
    {
        return match (true) {
            $this->status === self::DITOLAK => 'ditolak',
            $this->status === self::SELESAI => 'selesai',
            $this->status === self::SEDANG_DIKERJAKAN => 'sedang_dikerjakan',
            $this->is_urgent => 'mendesak',
            default => 'menunggu',
        };
    }

    /** Warna semantik kartu gelombang (wave card) dan kartu linimasa. */
    public function tone(): string
    {
        return match (true) {
            $this->status === self::DITOLAK || ($this->isOpen() && $this->is_urgent) => 'red',
            $this->status === self::SEDANG_DIKERJAKAN => 'amber',
            $this->status === self::SELESAI => 'green',
            default => 'blue',
        };
    }

    public function categoryLabel(): string
    {
        return Categories::label($this->category);
    }

    public function categoryShort(): string
    {
        return Categories::short($this->category);
    }

    public function categoryIcon(): string
    {
        return Categories::icon($this->category);
    }

    public function confirmationsCount(): int
    {
        return $this->confirmations_count ?? ReportConfirmation::count('report_id = ?', [$this->id]);
    }

    /** Jumlah konfirmasi dalam jendela waktu prioritas mendesak. */
    public function recentConfirmations(): int
    {
        $since = now()->modify('-'.config('urgent.window_minutes').' minutes');

        return ReportConfirmation::count('report_id = ? AND created_at >= ?', [$this->id, $since->format('Y-m-d H:i:s')]);
    }

    /** Pengguna pendukung terbaru. @return User[] */
    public function latestSupporters(int $limit = 8): array
    {
        return User::select(
            'SELECT u.* FROM report_confirmations rc JOIN users u ON u.id = rc.user_id WHERE rc.report_id = ? ORDER BY rc.created_at DESC, rc.id DESC LIMIT '.(int) $limit,
            [$this->id]
        );
    }

    /** Durasi sejak naik status Mendesak hingga selesai atau sekarang, dalam detik. */
    public function urgentSeconds(): int
    {
        return $this->urgent_at ? seconds_between($this->urgent_at, $this->resolved_at) : 0;
    }

    /** Lama dari laporan dibuat sampai selesai atau sekarang, dalam detik. */
    public function ageSeconds(): int
    {
        return seconds_between($this->created_at, $this->resolved_at);
    }

    public function isConfirmedBy(?User $user): bool
    {
        return $user !== null && ReportConfirmation::exists('report_id = ? AND user_id = ?', [$this->id, $user->id]);
    }

    public function roleOf(User $user): ?string
    {
        if ($this->reporter_id === $user->id) {
            return 'Pelapor';
        }

        return $this->isConfirmedBy($user) ? 'Pendukung Laporan' : null;
    }
}
