<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operators', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained('companies')
                ->restrictOnDelete();

            $table->string('name');
            $table->string('email');
            $table->string('dni');
            $table->string('phone')->nullable();
            $table->string('status', 16)->default('active');

            $table->timestamps();
            $table->softDeletes();

            $table->index('company_id');
            $table->index('status');
            $table->index('email');
            $table->index('dni');
            $table->unique(['company_id', 'email', 'deleted_at'], 'operators_company_email_deleted_at_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operators');
    }
};
