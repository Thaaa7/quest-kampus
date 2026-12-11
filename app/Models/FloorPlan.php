<?php

namespace App\Models;

class FloorPlan extends Model
{
    protected const TABLE = 'floor_plans';

    protected const FILLABLE = ['building_id', 'floor', 'image_path', 'label'];

    protected const CASTS = ['floor' => 'int'];

    public function building(): ?Building
    {
        return Building::find($this->building_id);
    }

    public static function forFloor(int $buildingId, ?int $floor): ?self
    {
        return $floor === null
            ? static::first('building_id = ? AND floor IS NULL', [$buildingId])
            : static::first('building_id = ? AND floor = ?', [$buildingId, $floor]);
    }
}
