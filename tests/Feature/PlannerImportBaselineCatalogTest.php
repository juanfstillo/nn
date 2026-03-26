<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\WorkPlanType;
use Database\Seeders\PlannerImportBaselineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlannerImportBaselineCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_baseline_seeder_is_idempotent_and_wires_task_group(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);
        $this->seed(PlannerImportBaselineSeeder::class);

        $this->assertSame(1, WorkPlanType::query()->where('slug', 'planner-import')->count());
        $this->assertSame(1, TaskGroup::query()->where('name', 'Importación Planner')->count());

        $group = TaskGroup::query()->where('name', 'Importación Planner')->firstOrFail();
        $task = Task::query()->where('name', 'Tareas importadas')->firstOrFail();
        $this->assertSame($group->id, $task->task_group_id);
        $this->assertTrue($task->subTasks()->exists() === false);
    }
}
