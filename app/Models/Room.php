<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['building_id', 'code', 'name', 'floor', 'qr_pin_x', 'qr_pin_y', 'qr_location_note', 'qr_needs_reprint'])]
class Room extends Model
{
    protected function casts(): array
    {
        return [
            'floor' => 'integer',
            'qr_printed_at' => 'datetime',
            'qr_pin_x' => 'float',
            'qr_pin_y' => 'float',
            'qr_needs_reprint' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Room $room) {
            $room->qr_token ??= self::newToken();
        });
    }

    public static function newToken(): string
    {
        return Str::lower(Str::random(24));
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }

    public function openReports(): HasMany
    {
        return $this->hasMany(Report::class)->open();
    }

    public function scanUrl(): string
    {
        return route('room.show', $this->qr_token);
    }

    public function location(): string
    {
        return $this->building->name.($this->floor === null ? '' : ', Lantai '.$this->floor);
    }

    /** Status kondisi ruangan operasional: mendesak, aktif, atau normal. */
    public function conditionStatus(): string
    {
        $reports = $this->relationLoaded('openReports') ? $this->openReports : $this->openReports()->get();
        if ($reports->contains('is_urgent', true)) {
            return 'mendesak';
        }

        return $reports->isNotEmpty() ? 'aktif' : 'normal';
    }

    public function conditionLabel(): string
    {
        return match ($this->conditionStatus()) {
            'mendesak' => 'Mendesak',
            'aktif' => 'Ada Laporan Aktif',
            default => 'Normal',
        };
    }

    public function conditionTone(): string
    {
        return match ($this->conditionStatus()) {
            'mendesak' => 'red',
            'aktif' => 'amber',
            default => 'green',
        };
    }

    public function hasPin(): bool
    {
        return $this->qr_pin_x !== null && $this->qr_pin_y !== null;
    }

    public function qrPinStatus(): string
    {
        if ($this->qr_needs_reprint) {
            return 'reset';
        }

        return $this->qr_printed_at !== null ? 'terpasang' : 'belum_dicetak';
    }

    public function qrPinLabel(): string
    {
        return match ($this->qrPinStatus()) {
            'reset' => 'Reset QR',
            'terpasang' => 'QR Terpasang',
            default => 'Belum Dicetak',
        };
    }

    public function qrPinTone(): string
    {
        return match ($this->qrPinStatus()) {
            'reset' => 'red',
            'terpasang' => 'green',
            default => 'amber',
        };
    }
}
