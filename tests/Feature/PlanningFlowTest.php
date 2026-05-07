<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Operator;
use App\Models\PlanItem;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkModule;
use App\Models\WorkPlanType;
use App\Repositories\MySQL\AreaRepository;
use App\Repositories\MySQL\CompanyRepository;
use App\Repositories\MySQL\LocationRepository;
use App\Repositories\MySQL\SubTaskRepository;
use App\Repositories\MySQL\WorkPlanRepository;
use Database\Seeders\PlannerImportBaselineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlanningFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_planning_operational_flow_end_to_end(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $companyRepo = new CompanyRepository;
        $locationRepo = new LocationRepository;
        $areaRepo = new AreaRepository;
        $workPlanRepo = new WorkPlanRepository;
        $subTaskRepo = new SubTaskRepository;

        $company = $companyRepo->findOrCreateByName('Flow Test Co');
        $location = $locationRepo->findOrCreateForCompany($company, 'Loc A');
        $area = $areaRepo->findOrCreateForLocation($location, 'Area A');

        $workPlanType = WorkPlanType::query()->where('slug', 'planner-import')->firstOrFail();
        $importTask = Task::query()->where('name', 'Tareas importadas')->firstOrFail();

        $workPlan = $workPlanRepo->createWithIngestion(
            $company,
            $workPlanType,
            'Flow plan',
            (string) Str::ulid(),
        );

        $subTask = $subTaskRepo->findOrCreateByNameForTask($importTask, 'Flow catalog task');

        PlanItem::query()->create([
            'work_plan_id' => $workPlan->id,
            'area_id' => $area->id,
            'sub_task_id' => $subTask->id,
            'measure_value' => null,
            'unit_of_measure_id' => null,
        ]);

        $user = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'flow-user@example.test',
        ]);

        $operator = Operator::query()->create([
            'company_id' => $company->id,
            'name' => 'Flow Operator',
            'email' => 'flow-op@example.test',
            'dni' => 'FLOW-OP-1',
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $this->actingAs($user, 'sanctum');

        $planningResponse = $this->postJson('/api/plannings', [
            'name' => 'Semana prueba',
            'date_from' => '2026-01-05',
            'date_to' => '2026-01-11',
        ]);
        $planningResponse->assertCreated();
        $planningId = (int) $planningResponse->json('data.id');

        $this->postJson("/api/plannings/{$planningId}/assign-operator", [
            'operator_id' => $operator->id,
        ])->assertOk();

        $moduleResponse = $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Turno prueba',
            'scheduled_date' => '2026-01-06',
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ]);
        $moduleResponse->assertCreated();
        $moduleResponse->assertJsonPath('data.functional_name', 'Turno prueba');
        $moduleResponse->assertJsonPath('data.operator_id', null);
        $workModuleId = (int) $moduleResponse->json('data.id');

        $tasksResponse = $this->getJson('/api/tasks');
        $tasksResponse->assertOk();
        $tasksResponse->assertJsonStructure([
            'data' => [
                [
                    'id',
                    'name',
                    'rubro',
                    'sector',
                    'subsector',
                    'frecuencia',
                    'tiempoPorVez',
                ],
            ],
        ]);

        $this->postJson("/api/work-modules/{$workModuleId}/assignments", [
            'task_id' => $subTask->id,
            'operator_id' => $operator->id,
        ])->assertCreated();

        $fullResponse = $this->getJson("/api/plannings/{$planningId}/full");
        $fullResponse->assertOk();
        $fullResponse->assertJsonPath('data.id', $planningId);
        $fullResponse->assertJsonPath('data.schema_version', 6);
        $fullResponse->assertJsonCount(1, 'data.work_modules');
        $fullResponse->assertJsonPath('data.work_modules.0.id', $workModuleId);
        $fullResponse->assertJsonPath('data.work_modules.0.functional_name', 'Turno prueba');
        $fullResponse->assertJsonCount(1, 'data.work_modules.0.assignments');
        // Plan item sin plan_item_task_configs: snapshot Tetris en assignment queda null → /full usa 0.
        $fullResponse->assertJsonPath('data.work_modules.0.assignments.0.tiempoPorVez', 0);
        $fullResponse->assertJsonPath('data.work_modules.0.assignments.0.frecuencia', 0);
        $fullResponse->assertJsonPath('data.work_modules.0.assignments.0.position', 0);
    }
}
