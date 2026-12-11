<?php

namespace App\Models;

class Certificate extends Model
{
    protected const TABLE = 'certificates';

    protected const FILLABLE = ['user_id', 'tier', 'serial', 'valid_reports', 'issued_at'];

    protected const CASTS = ['valid_reports' => 'int'];

    public function routeKey(): string
    {
        return $this->serial;
    }

    public function user(): ?User
    {
        return User::find($this->user_id);
    }

    public function info(): array
    {
        return config("certificates.{$this->tier}", [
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
