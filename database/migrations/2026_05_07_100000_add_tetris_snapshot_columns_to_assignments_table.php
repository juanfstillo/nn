<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->unsignedInteger('position')->nullable()->after('work_module_id');
            $table->unsignedInteger('frecuencia')->nullable()->after('sub_task_id');
            $table->unsignedInteger('duration_seconds')->nullable()->after('frecuencia');
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn(['position', 'frecuencia', 'duration_seconds']);
        });
    }
};
