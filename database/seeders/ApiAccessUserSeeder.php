<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Local/dev API user for Sanctum token issuance (change password in production).
 */
class ApiAccessUserSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::query()->first();
        if ($company === null) {
            $company = Company::query()->create(['name' => 'Default Company']);
        }

        User::query()->updateOrCreate(
            ['email' => 'planner-api@example.test'],
            [
                'name' => 'Planner API',
                'password' => 'password',
                'company_id' => $company->id,
            ]
        );
    }
}
