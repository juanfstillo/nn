<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\WorkPlanType;
use Illuminate\Database\Seeder;

class PlannerImportBaselineSeeder extends Seeder
{
    public function run(): void
    {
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
