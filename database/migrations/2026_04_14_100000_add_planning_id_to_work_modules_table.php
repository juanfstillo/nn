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
        if (! Schema::hasColumn('work_modules', 'planning_id')) {
            Schema::table('work_modules', function (Blueprint $table) {
                $table->unsignedBigInteger('planning_id')->nullable()->after('company_id');
                $table->index('planning_id');
                $table->foreign('planning_id')
                    ->references('id')
                    ->on('plannings')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('planning_work_module')) {
            DB::table('planning_work_module')->orderBy('id')->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('work_modules')
                        ->where('id', $row->work_module_id)
                        ->update(['planning_id' => $row->planning_id]);
                }
            }, 'id');

            Schema::dropIfExists('planning_work_module');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('work_modules', 'planning_id')) {
            Schema::table('work_modules', function (Blueprint $table) {
                $table->dropForeign(['planning_id']);
                $table->dropColumn('planning_id');
            });
        }
    }
};
