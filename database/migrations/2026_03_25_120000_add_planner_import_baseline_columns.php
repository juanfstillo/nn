<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('name')->nullable()->after('id');
            $table->index('name');
        });

        Schema::table('locations', function (Blueprint $table) {
            $table->string('name')->nullable()->after('id');
            $table->index('name');
        });

        Schema::table('areas', function (Blueprint $table) {
            $table->string('name')->nullable()->after('id');
            $table->index('name');
        });

        Schema::table('company_location', function (Blueprint $table) {
            $table->foreignId('company_id')
                ->after('id')
                ->constrained('companies')
                ->restrictOnDelete();
            $table->foreignId('location_id')
                ->constrained('locations')
                ->restrictOnDelete();
            $table->unique(['company_id', 'location_id']);
        });

        Schema::table('location_area', function (Blueprint $table) {
            $table->foreignId('location_id')
                ->after('id')
                ->constrained('locations')
                ->restrictOnDelete();
            $table->foreignId('area_id')
                ->constrained('areas')
                ->restrictOnDelete();
            $table->unique(['location_id', 'area_id']);
        });
    }

    public function down(): void
    {
        Schema::table('location_area', function (Blueprint $table) {
            $table->dropUnique(['location_id', 'area_id']);
            $table->dropForeign(['location_id']);
            $table->dropForeign(['area_id']);
            $table->dropColumn(['location_id', 'area_id']);
        });

        Schema::table('company_location', function (Blueprint $table) {
            $table->dropUnique(['company_id', 'location_id']);
            $table->dropForeign(['company_id']);
            $table->dropForeign(['location_id']);
            $table->dropColumn(['company_id', 'location_id']);
        });

        Schema::table('areas', function (Blueprint $table) {
            $table->dropIndex(['name']);
            $table->dropColumn('name');
        });

        Schema::table('locations', function (Blueprint $table) {
            $table->dropIndex(['name']);
            $table->dropColumn('name');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex(['name']);
            $table->dropColumn('name');
        });
    }
};
