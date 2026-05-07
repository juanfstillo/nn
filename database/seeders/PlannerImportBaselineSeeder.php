<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\WorkPlanType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlannerImportBaselineSeeder extends Seeder
{
    /**
     * Frequency row required by {@see \App\Actions\Planner\ImportPlannerPlanAction} for
     * {@code plan_item_task_configs.frequency_id}. Real planner frequency integer is stored in
     * {@code times_per_week} on each config (legacy column name; semantic = planner frequency code).
     */
    public const PLANNER_IMPORT_FREQUENCY_NAME = 'planner-import-default';

    public function run(): void
    {
        $now = now();

        DB::table('frequencies')->updateOrInsert(
            ['name' => self::PLANNER_IMPORT_FREQUENCY_NAME],
            [
                'abbreviation' => 'import',
                'monthly_repetitions' => null,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ],
        );

        WorkPlanType::query()->firstOrCreate(
            ['slug' => 'planner-import'],
            ['name' => 'Planner Import']
        );

        $group = TaskGroup::query()->firstOrCreate(
            ['name' => 'Importación Planner']
        );

        Task::query()->firstOrCreate(
            [
                'task_group_id' => $group->id,
                'name' => 'Tareas importadas',
            ],
            []
        );
    }
}
