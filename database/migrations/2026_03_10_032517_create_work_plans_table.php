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
        Schema::create('work_plans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            $table->foreignId('work_plan_type_id')
                ->constrained('work_plan_types')
                ->restrictOnDelete();

            $table->string('name');
            $table->date('executed_from')->nullable();
            $table->date('executed_to')->nullable();

            $table->string('source_document_id')->nullable();
            $table->string('source_ingestion_id')->nullable();
            $table->string('source_snapshot_id')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('company_id');
            $table->index('work_plan_type_id');
            $table->index('deleted_at');
            $table->index(['company_id', 'deleted_at']);
            $table->index('source_document_id');
            $table->index('source_ingestion_id');
            $table->index('source_snapshot_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_plans');
    }
};