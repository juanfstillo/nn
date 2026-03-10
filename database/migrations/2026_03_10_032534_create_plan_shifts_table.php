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
        Schema::create('plan_shifts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('work_plan_id')
                ->constrained('work_plans')
                ->restrictOnDelete();

            $table->foreignId('shift_id')
                ->constrained('shifts')
                ->restrictOnDelete();

            $table->unsignedInteger('sort_order')->default(0);

            $table->foreignId('assigned_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->decimal('title_hours', 8, 2)->nullable();
            $table->decimal('title_percentage', 8, 2)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('work_plan_id');
            $table->index(['work_plan_id', 'shift_id']);
            $table->index('assigned_user_id');
            $table->index('deleted_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plan_shifts');
    }
};