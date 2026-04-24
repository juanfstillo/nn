<?php

declare(strict_types=1);

use App\Models\Assignment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->enum('source', [Assignment::SOURCE_MANUAL, Assignment::SOURCE_BULK])
                ->default(Assignment::SOURCE_MANUAL)
                ->after('sub_task_id');
        });

        // Filas sin subtarea operativa corresponden al modelo bulk histórico (task padre, sub_task_id null).
        DB::table('assignments')
            ->whereNull('sub_task_id')
            ->update(['source' => Assignment::SOURCE_BULK]);
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
