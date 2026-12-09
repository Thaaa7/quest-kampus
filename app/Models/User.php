<?php

namespace App\Models;

use App\Support\Format;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['name', 'identifier', 'role', 'faculty', 'is_active', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    public const MAHASISWA = 'mahasiswa';

    public const TEKNISI = 'teknisi';

    public const ADMIN = 'admin';

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function reportedReports(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function confirmations(): HasMany
    {
        return $this->hasMany(ReportConfirmation::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function homeRoute(): string
    {
        return match ($this->role) {
            self::TEKNISI => route('technician.queue'),
            self::ADMIN => route('admin.stats'),
            default => route('beranda'),
        };
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::TEKNISI => 'Teknisi Sarpras',
            self::ADMIN => 'Admin Kampus',
            default => 'Pelapor',
        };
    }

    public function initials(): string
    {
        return Format::initials($this->name);
    }

    /** Laporan yang dibuat sendiri dan sudah diselesaikan teknisi. */
    public function validReportsCount(): int
    {
        return $this->reportedReports()->where('status', Report::SELESAI)->count();
    }

    /** Laporan yang dibuat sendiri dan masih terbuka (menunggu atau sedang dikerjakan). */
    public function activeReportsCount(): int
    {
        return $this->reportedReports()->open()->count();
    }
}
