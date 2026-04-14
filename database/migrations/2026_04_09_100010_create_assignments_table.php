<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tasksExist = Schema::hasTable('tasks');

        Schema::create('assignments', function (Blueprint $table) use ($tasksExist) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->cascadeOnDelete();

            if ($tasksExist) {
                $table->foreignId('task_id')
                    ->nullable()
                    ->constrained('tasks')
                    ->nullOnDelete();
            } else {
                $table->foreignId('task_id')->nullable();
            }

            $table->foreignId('work_module_id')
                ->nullable()
                ->constrained('work_modules')
                ->nullOnDelete();

            $table->foreignId('operator_id')
                ->nullable()
                ->constrained('operators')
                ->nullOnDelete();

            $table->date('scheduled_date');

            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'scheduled_date'], 'assignments_company_scheduled_date_index');
            $table->index('operator_id', 'assignments_operator_id_index');
            $table->index('work_module_id', 'assignments_work_module_id_index');

            $table->unique(
                ['company_id', 'task_id', 'scheduled_date', 'deleted_at'],
                'assignments_company_task_scheduled_deleted_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignments');
    }
};
