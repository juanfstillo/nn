<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\RoleCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        foreach (RoleCatalog::ALL as $slug => $name) {
            DB::table('roles')->updateOrInsert(
                ['slug' => $slug],
                ['name' => $name, 'updated_at' => $now, 'created_at' => $now],
            );
        }
    }
}
