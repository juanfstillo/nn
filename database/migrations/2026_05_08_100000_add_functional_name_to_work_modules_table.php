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
            $table->string('functional_name', 255)->nullable()->after('company_id');
        });
    }

    public function down(): void
    {
        Schema::table('work_modules', function (Blueprint $table) {
            $table->dropColumn('functional_name');
        });
    }
};
