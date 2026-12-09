<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'tier', 'serial', 'valid_reports', 'issued_at'])]
class Certificate extends Model
{
    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'valid_reports' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'serial';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function info(): array
    {
        return config("laporfasilitas.certificates.{$this->tier}", [
            'key' => $this->tier,
            'name' => 'E-Sertifikat Kontribusi '.ucfirst($this->tier),
            'label' => 'Kontribusi '.ucfirst($this->tier),
            'code' => strtoupper(substr($this->tier, 0, 1)),
            'skp' => $this->tier === 'utama' ? 10 : 5,
            'min_valid_reports' => $this->tier === 'utama' ? 15 : 5,
        ]);
    }

    public function verifyUrl(): string
    {
        return route('verify.show', $this->serial);
    }
}
