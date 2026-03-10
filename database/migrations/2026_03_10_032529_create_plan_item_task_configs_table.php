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
        Schema::create('plan_item_task_configs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('plan_item_id')
                ->constrained('plan_items')
                ->restrictOnDelete();

            $table->unsignedInteger('sort_order')->default(0);

            $table->foreignId('frequency_id')
                ->constrained('frequencies')
                ->restrictOnDelete();

            $table->foreignId('intensity_id')
                ->nullable()
                ->constrained('intensities')
                ->nullOnDelete();

            $table->unsignedInteger('duration_minutes')->nullable();
            $table->unsignedInteger('times_per_week')->nullable();
            $table->json('corrective_config')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('plan_item_id');
            $table->index(['plan_item_id', 'sort_order']);
            $table->index('deleted_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plan_item_task_configs');
    }
};