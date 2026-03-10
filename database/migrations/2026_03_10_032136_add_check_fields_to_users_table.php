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
        Schema::table('users', function (Blueprint $table) {
            $table->string('legacy_identifier')->nullable()->after('email');
            $table->json('metadata')->nullable()->after('password');
            $table->softDeletes();

            $table->index('deleted_at');
            $table->index('legacy_identifier');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['deleted_at']);
            $table->dropIndex(['legacy_identifier']);

            $table->dropSoftDeletes();
            $table->dropColumn(['legacy_identifier', 'metadata']);
        });
    }
};