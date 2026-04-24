<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $subTasksExist = Schema::hasTable('sub_tasks');

        Schema::table('assignments', function (Blueprint $table) {
            $table->dropUnique('assignments_company_task_scheduled_deleted_unique');
        });

        Schema::table('assignments', function (Blueprint $table) use ($subTasksExist) {
            if ($subTasksExist) {
                $table->foreignId('sub_task_id')
                    ->nullable()
                    ->after('task_id')
                    ->constrained('sub_tasks')
                    ->nullOnDelete();
            } else {
                $table->foreignId('sub_task_id')->nullable()->after('task_id');
            }

            $table->index('sub_task_id', 'assignments_sub_task_id_index');

            $table->unique(
                ['company_id', 'sub_task_id', 'scheduled_date', 'deleted_at'],
                'assignments_company_subtask_sched_deleted_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropUnique('assignments_company_subtask_sched_deleted_unique');
            $table->dropIndex('assignments_sub_task_id_index');
            $table->dropConstrainedForeignId('sub_task_id');
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->unique(
                ['company_id', 'task_id', 'scheduled_date', 'deleted_at'],
                'assignments_company_task_scheduled_deleted_unique'
            );
        });
    }
};
