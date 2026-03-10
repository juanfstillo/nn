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
        Schema::create('scheduled_slots', function (Blueprint $table) {
            $table->id();

            $table->foreignId('plan_item_task_config_id')
                ->constrained('plan_item_task_configs')
                ->restrictOnDelete();

            $table->foreignId('work_plan_id')
                ->constrained('work_plans')
                ->restrictOnDelete();

            $table->foreignId('plan_shift_id')
                ->constrained('plan_shifts')
                ->restrictOnDelete();

            $table->unsignedTinyInteger('day_of_week')->nullable();
            $table->unsignedInteger('start_minute')->nullable();
            $table->unsignedInteger('end_minute')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();

            $table->string('slot_name')->nullable();
            $table->unsignedInteger('sort_order')->nullable();
            $table->string('color')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('plan_item_task_config_id');
            $table->index('work_plan_id');
            $table->index(['work_plan_id', 'day_of_week']);
            $table->index(['plan_item_task_config_id', 'work_plan_id']);
            $table->index('deleted_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scheduled_slots');
    }
};