<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Memberships are now the source of truth for user<->company. The legacy
     * users.company_id column stays as a default-company hint for users with
     * multiple memberships, but is no longer required.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'company_id')) {
            return;
        }

        DB::statement('ALTER TABLE users MODIFY company_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'company_id')) {
            return;
        }

        if (! DB::table('companies')->exists()) {
            DB::table('companies')->insert([
                'name' => 'Default Company',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $companyId = (int) DB::table('companies')->orderBy('id')->value('id');

        DB::table('users')->whereNull('company_id')->update(['company_id' => $companyId]);

        DB::statement('ALTER TABLE users MODIFY company_id BIGINT UNSIGNED NOT NULL');
    }
};
