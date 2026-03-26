<?php

declare(strict_types=1);

namespace App\Repositories\MySQL;

use App\Models\Company;

final class CompanyRepository
{
    public function findOrCreateByName(string $name): Company
    {
        $company = Company::query()->where('name', $name)->first();

        if ($company !== null) {
            return $company;
        }

        return Company::query()->create(['name' => $name]);
    }
}
