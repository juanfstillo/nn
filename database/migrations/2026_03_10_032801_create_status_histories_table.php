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
        Schema::create('status_histories', function (Blueprint $table) {
            $table->id();

            $table->string('historizable_type');
            $table->unsignedBigInteger('historizable_id');

            $table->foreignId('previous_state_id')
                ->nullable()
                ->constrained('execution_states')
                ->nullOnDelete();

            $table->foreignId('new_state_id')
                ->constrained('execution_states')
                ->restrictOnDelete();

            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('changed_at');
            $table->text('comment')->nullable();

            $table->timestamps();

            $table->index(['historizable_type', 'historizable_id'], 'sh_historizable_idx');
            $table->index(
                ['historizable_type', 'historizable_id', 'changed_at'],
                'sh_historizable_changed_idx'
            );
            $table->index('new_state_id', 'sh_new_state_idx');
            $table->index('changed_by', 'sh_changed_by_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('status_histories');
    }
};