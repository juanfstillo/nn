<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Seeds the fixed role catalog and gives every existing user an Owner
     * membership in its current company, so the membership model can become
     * the source of truth without breaking pre-existing accounts.
     */
    public function up(): void
    {
        $now = now();

        foreach (\App\Support\RoleCatalog::ALL as $slug => $name) {
            $exists = DB::table('roles')->where('slug', $slug)->exists();

            if (! $exists) {
                DB::table('roles')->insert([
                    'name' => $name,
                    'slug' => $slug,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $ownerRoleId = (int) DB::table('roles')->where('slug', \App\Support\RoleCatalog::OWNER)->value('id');

        $users = DB::table('users')->whereNotNull('company_id')->get(['id', 'company_id', 'password']);

        foreach ($users as $user) {
            $hasMembership = DB::table('company_memberships')
                ->where('user_id', $user->id)
                ->where('company_id', $user->company_id)
                ->whereNull('deleted_at')
                ->exists();

            if (! $hasMembership) {
                DB::table('company_memberships')->insert([
                    'user_id' => $user->id,
                    'role_id' => $ownerRoleId,
                    'company_id' => $user->company_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Users that already have a password are considered activated accounts.
        DB::table('users')
            ->whereNotNull('password')
            ->whereNull('activated_at')
            ->update(['activated_at' => $now]);
    }

    public function down(): void
    {
        // Data backfill; nothing safe to reverse automatically.
    }
};
