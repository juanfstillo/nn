<?php

declare(strict_types=1);

namespace App\Repositories\MySQL;

use App\Models\Area;
use App\Models\Location;

final class AreaRepository
{
    public function findOrCreateForLocation(Location $location, string $name): Area
    {
        $area = $location->areas()->where('areas.name', $name)->first();

        if ($area !== null) {
            return $area;
        }

        $area = Area::query()->create(['name' => $name]);
        $location->areas()->attach($area->id);

        return $area;
    }
}
