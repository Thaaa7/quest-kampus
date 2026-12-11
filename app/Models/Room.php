<?php

namespace App\Models;

class Room extends Model
{
    protected const TABLE = 'rooms';

    protected const FILLABLE = ['building_id', 'code', 'name', 'floor', 'qr_pin_x', 'qr_pin_y', 'qr_location_note', 'qr_needs_reprint'];

    protected const CASTS = ['floor' => 'int', 'qr_pin_x' => 'float', 'qr_pin_y' => 'float', 'qr_needs_reprint' => 'bool'];

    public static function create(array $data): static
    {
        $room = new static;
        $room->fill($data);
        $room->qr_token = self::newToken();
        $room->save();

        return $room;
    }

    public static function newToken(): string
    {
        $alphabet = 'abcdefghijklmnopqrstuvwxyz0123456789';
        $token = '';
        for ($i = 0; $i < 24; $i++) {
            $token .= $alphabet[random_int(0, 35)];
        }

        return $token;
    }

    public static function findByToken(string $token): ?self
    {
        return static::first('qr_token = ?', [$token]);
    }

    public function building(): ?Building
    {
        return Building::find($this->building_id);
    }

    /** Laporan terbuka: mendesak dulu lalu yang paling lama. @return Report[] */
    public function openReports(): array
    {
        return Report::where('room_id = ? AND '.Report::OPEN.' ORDER BY is_urgent DESC, created_at, id', [$this->id]);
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
        $reports = $this->openReports;
        foreach ($reports as $report) {
            if ($report->is_urgent) {
                return 'mendesak';
            }
        }

        return $reports ? 'aktif' : 'normal';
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
