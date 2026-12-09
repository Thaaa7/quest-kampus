<?php

namespace App\Models;

use App\Support\Categories;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['room_id', 'reporter_id', 'category', 'description', 'photo_before'])]
class Report extends Model
{
    public const MENUNGGU = 'menunggu';

    public const SEDANG_DIKERJAKAN = 'sedang_dikerjakan';

    public const SELESAI = 'selesai';

    public const DITOLAK = 'ditolak';

    protected function casts(): array
    {
        return [
            'is_urgent' => 'boolean',
            'urgent_at' => 'datetime',
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
            'flagged_at' => 'datetime',
            'rejected_at' => 'datetime',
            'audited_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function rejector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function auditor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'audited_by');
    }

    public function confirmations(): HasMany
    {
        return $this->hasMany(ReportConfirmation::class);
    }

    /** Laporan yang belum selesai dan belum ditolak. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [self::MENUNGGU, self::SEDANG_DIKERJAKAN]);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, [self::MENUNGGU, self::SEDANG_DIKERJAKAN], true);
    }

    /** Kunci cap status yang dipakai komponen <x-stamp>. */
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
        return $this->confirmations_count ?? $this->confirmations()->count();
    }

    /** Jumlah konfirmasi dalam jendela waktu prioritas mendesak. */
    public function recentConfirmations(): int
    {
        $window = config('laporfasilitas.urgent.window_minutes');

        return $this->confirmations()->where('created_at', '>=', now()->subMinutes($window))->count();
    }

    /** Durasi sejak naik status Mendesak hingga selesai atau sekarang, dalam detik. */
    public function urgentSeconds(): int
    {
        if (! $this->urgent_at) {
            return 0;
        }

        return (int) $this->urgent_at->diffInSeconds($this->resolved_at ?? now(), true);
    }

    /** Lama dari laporan dibuat sampai selesai atau sekarang, dalam detik. */
    public function ageSeconds(): int
    {
        return (int) $this->created_at->diffInSeconds($this->resolved_at ?? now(), true);
    }

    public function isConfirmedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->confirmations()->where('user_id', $user->id)->exists();
    }

    public function roleOf(User $user): ?string
    {
        if ($this->reporter_id === $user->id) {
            return 'Pelapor';
        }

        return $this->isConfirmedBy($user) ? 'Pendukung Laporan' : null;
    }
}
