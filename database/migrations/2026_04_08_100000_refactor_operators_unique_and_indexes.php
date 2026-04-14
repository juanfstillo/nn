<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('operators')) {
            return;
        }

        if ($this->indexExists('operators', 'operators_company_email_unique')) {
            Schema::table('operators', function (Blueprint $table) {
                $table->dropUnique('operators_company_email_unique');
            });
        }

        if (! $this->indexExists('operators', 'operators_company_email_deleted_at_unique')) {
            Schema::table('operators', function (Blueprint $table) {
                $table->unique(['company_id', 'email', 'deleted_at'], 'operators_company_email_deleted_at_unique');
            });
        }

        if (! $this->indexExists('operators', 'operators_email_index')) {
            Schema::table('operators', function (Blueprint $table) {
                $table->index('email', 'operators_email_index');
            });
        }

        if (! $this->indexExists('operators', 'operators_dni_index')) {
            Schema::table('operators', function (Blueprint $table) {
                $table->index('dni', 'operators_dni_index');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('operators')) {
            return;
        }

        if ($this->indexExists('operators', 'operators_dni_index')) {
            Schema::table('operators', function (Blueprint $table) {
                $table->dropIndex('operators_dni_index');
            });
        }

        if ($this->indexExists('operators', 'operators_email_index')) {
            Schema::table('operators', function (Blueprint $table) {
                $table->dropIndex('operators_email_index');
            });
        }

        if ($this->indexExists('operators', 'operators_company_email_deleted_at_unique')) {
            Schema::table('operators', function (Blueprint $table) {
                $table->dropUnique('operators_company_email_deleted_at_unique');
            });
        }

        if (! $this->indexExists('operators', 'operators_company_email_unique')) {
            Schema::table('operators', function (Blueprint $table) {
                $table->unique(['company_id', 'email'], 'operators_company_email_unique');
            });
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $database = Schema::getConnection()->getDatabaseName();

        $row = DB::selectOne(
            'SELECT 1 AS ok FROM information_schema.statistics WHERE table_schema = ? AND table_name = ? AND index_name = ? LIMIT 1',
            [$database, $table, $indexName]
        );

        return $row !== null;
    }
};
