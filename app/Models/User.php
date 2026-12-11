<?php

namespace App\Models;

use App\Support\Format;

class User extends Model
{
    protected const TABLE = 'users';

    protected const FILLABLE = ['name', 'identifier', 'role', 'faculty', 'is_active', 'password'];

    protected const CASTS = ['is_active' => 'bool'];

    public const MAHASISWA = 'mahasiswa';

    public const TEKNISI = 'teknisi';

    public const ADMIN = 'admin';

    /** Kata sandi selalu disimpan sebagai hash bcrypt (kompatibel dengan data Laravel lama). */
    public function forceFill(array $data): static
    {
        if (isset($data['password']) && password_get_info($data['password'])['algo'] === null) {
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        }

        return parent::forceFill($data);
    }

    public static function create(array $data): static
    {
        return parent::create($data + ['is_active' => true]);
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
        return Report::count('reporter_id = ? AND status = ?', [$this->id, Report::SELESAI]);
    }

    /** Laporan yang dibuat sendiri dan masih terbuka (menunggu atau sedang dikerjakan). */
    public function activeReportsCount(): int
    {
        return Report::count('reporter_id = ? AND '.Report::OPEN, [$this->id]);
    }

    public function confirmationsCount(): int
    {
        return ReportConfirmation::count('user_id = ?', [$this->id]);
    }

    /** @return array<string, Certificate> per tier */
    public function certificatesByTier(): array
    {
        $out = [];
        foreach (Certificate::where('user_id = ?', [$this->id]) as $certificate) {
            $out[$certificate->tier] = $certificate;
        }

        return $out;
    }
}
