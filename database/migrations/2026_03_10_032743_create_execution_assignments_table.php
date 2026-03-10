<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('execution_assignments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('scheduled_slot_id')
                ->constrained('scheduled_slots')
                ->restrictOnDelete();

            $table->foreignId('work_plan_id')
                ->constrained('work_plans')
                ->restrictOnDelete();

            $table->foreignId('worker_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('execution_state_id')
                ->constrained('execution_states')
                ->restrictOnDelete();

            $table->date('scheduled_date');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('observations')->nullable();
            $table->string('denormalized_sub_task_name')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['worker_id', 'scheduled_date'], 'ea_worker_date_idx');
            $table->index(['work_plan_id', 'scheduled_date'], 'ea_plan_date_idx');
            $table->index(['scheduled_slot_id', 'scheduled_date'], 'ea_slot_date_idx');
            $table->index('execution_state_id', 'ea_state_idx');
            $table->index(
                ['worker_id', 'scheduled_date', 'execution_state_id'],
                'ea_worker_date_state_idx'
            );
            $table->index('deleted_at', 'ea_deleted_at_idx');

            $table->unique(
                ['scheduled_slot_id', 'scheduled_date', 'worker_id'],
                'ea_slot_date_worker_unq'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('execution_assignments');
    }
};