<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Links the planner roster (operators) to real login users. For each
     * existing operator: find-or-create the user by email (invited state, no
     * password), ensure an Operario membership in the operator's company, and
     * store the link in operators.user_id.
     */
    public function up(): void
    {
        Schema::table('operators', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('company_id')
                ->constrained('users')
                ->nullOnDelete();

            $table->index(['company_id', 'user_id']);
        });

        $now = now();
        $operarioRoleId = DB::table('roles')
            ->where('slug', \App\Support\RoleCatalog::OPERARIO)
            ->value('id');

        $operators = DB::table('operators')->whereNull('deleted_at')->get();

        foreach ($operators as $operator) {
            $userId = DB::table('users')->where('email', $operator->email)->value('id');

            if ($userId === null) {
                $userId = DB::table('users')->insertGetId([
                    'name' => $operator->name,
                    'email' => $operator->email,
                    'password' => null,
                    'company_id' => $operator->company_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if ($operarioRoleId !== null) {
                $hasMembership = DB::table('company_memberships')
                    ->where('user_id', $userId)
                    ->where('role_id', $operarioRoleId)
                    ->where('company_id', $operator->company_id)
                    ->exists();

                if (! $hasMembership) {
                    DB::table('company_memberships')->insert([
                        'user_id' => $userId,
                        'role_id' => $operarioRoleId,
                        'company_id' => $operator->company_id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            DB::table('operators')->where('id', $operator->id)->update(['user_id' => $userId]);
        }
    }

    public function down(): void
    {
        Schema::table('operators', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'user_id']);
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
