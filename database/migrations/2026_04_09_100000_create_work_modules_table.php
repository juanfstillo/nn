<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_modules', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            $table->date('scheduled_date');
            $table->unsignedTinyInteger('duration_hours');
            $table->foreignId('operator_id')
                ->nullable()
                ->constrained('operators')
                ->nullOnDelete();

            $table->integer('position')->default(0);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'scheduled_date']);
            $table->index('operator_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_modules');
    }
};
