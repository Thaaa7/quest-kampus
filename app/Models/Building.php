<?php

namespace App\Models;

class Building extends Model
{
    protected const TABLE = 'buildings';

    protected const FILLABLE = ['code', 'name'];

    /** @return Room[] */
    public function rooms(): array
    {
        return Room::where('building_id = ? ORDER BY floor, code', [$this->id]);
    }

    public function roomsCount(): int
    {
        return $this->rooms_count ?? Room::count('building_id = ?', [$this->id]);
    }

    /** Semua gedung, diurutkan nama, beserta rooms_count. */
    public static function withRoomsCount(): array
    {
        return static::select('SELECT b.*, (SELECT COUNT(*) FROM rooms r WHERE r.building_id = b.id) AS rooms_count FROM buildings b ORDER BY b.name');
    }
}
