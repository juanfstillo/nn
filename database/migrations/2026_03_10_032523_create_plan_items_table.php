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
        Schema::create('plan_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('work_plan_id')
                ->constrained('work_plans')
                ->restrictOnDelete();

            $table->foreignId('area_id')
                ->constrained('areas')
                ->restrictOnDelete();

            $table->foreignId('sub_task_id')
                ->constrained('sub_tasks')
                ->restrictOnDelete();

            $table->decimal('measure_value', 12, 2)->nullable();

            $table->foreignId('unit_of_measure_id')
                ->nullable()
                ->constrained('units_of_measure')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index('work_plan_id');
            $table->index(['work_plan_id', 'area_id']);
            $table->index(['work_plan_id', 'sub_task_id']);
            $table->index('deleted_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plan_items');
    }
};