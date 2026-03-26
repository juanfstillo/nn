<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Local/dev API user for Sanctum token issuance (change password in production).
 */
class ApiAccessUserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'planner-api@example.test'],
            [
                'name' => 'Planner API',
                'password' => 'password',
            ]
        );
    }
}
