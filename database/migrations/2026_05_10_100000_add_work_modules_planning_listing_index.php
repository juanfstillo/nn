<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('work_modules', function (Blueprint $table) {
            $table->index(
                ['planning_id', 'deleted_at', 'scheduled_date', 'position'],
                'work_modules_planning_deleted_scheduled_position_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('work_modules', function (Blueprint $table) {
            $table->dropIndex('work_modules_planning_deleted_scheduled_position_index');
        });
    }
};
