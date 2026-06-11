<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_role_quotas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->cascadeOnDelete();

            $table->foreignId('role_id')
                ->constrained('roles')
                ->restrictOnDelete();

            $table->unsignedInteger('quota');

            $table->timestamps();

            $table->unique(['company_id', 'role_id'], 'company_role_quotas_company_role_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_role_quotas');
    }
};
