<?php

declare(strict_types=1);

namespace App\Repositories\MySQL;

use App\Models\Company;
use App\Models\Location;

final class LocationRepository
{
    public function findOrCreateForCompany(Company $company, string $name): Location
    {
        $location = $company->locations()->where('locations.name', $name)->first();

        if ($location !== null) {
            return $location;
        }

        $location = Location::query()->create(['name' => $name]);
        $company->locations()->attach($location->id);

        return $location;
    }
}
