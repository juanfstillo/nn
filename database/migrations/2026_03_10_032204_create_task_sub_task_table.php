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
        Schema::create('task_sub_task', function (Blueprint $table) {
            $table->id();

            $table->foreignId('task_id')
                ->constrained('tasks')
                ->restrictOnDelete();

            $table->foreignId('sub_task_id')
                ->constrained('sub_tasks')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(['task_id', 'sub_task_id']);
            $table->index(['sub_task_id', 'task_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_sub_task');
    }
};