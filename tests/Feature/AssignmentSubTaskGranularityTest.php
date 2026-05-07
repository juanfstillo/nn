<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Assignment;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AssignmentSubTaskGranularityTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_subtasks_same_parent_task_can_be_assigned_same_date_same_module(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $companyRepo = new CompanyRepository;
        $locationRepo = new LocationRepository;
        $areaRepo = new AreaRepository;
        $workPlanRepo = new WorkPlanRepository;
        $subTaskRepo = new SubTaskRepository;

        $company = $companyRepo->findOrCreateByName('Granularity Co');
        $location = $locationRepo->findOrCreateForCompany($company, 'Gran Loc');
        $area = $areaRepo->findOrCreateForLocation($location, 'Gran Area');

        $workPlanType = WorkPlanType::query()->where('slug', 'planner-import')->firstOrFail();
        $importTask = Task::query()->where('name', 'Tareas importadas')->firstOrFail();

        $workPlan = $workPlanRepo->createWithIngestion(
            $company,
            $workPlanType,
            'Gran plan',
            (string) Str::ulid(),
        );

        $subTaskA = $subTaskRepo->findOrCreateByNameForTask($importTask, 'Gran sub A');
        $subTaskB = $subTaskRepo->findOrCreateByNameForTask($importTask, 'Gran sub B');

        foreach ([$subTaskA, $subTaskB] as $st) {
            PlanItem::query()->create([
                'work_plan_id' => $workPlan->id,
                'area_id' => $area->id,
                'sub_task_id' => $st->id,
                'measure_value' => null,
                'unit_of_measure_id' => null,
            ]);
        }

        $user = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'gran-user@example.test',
        ]);

        $operator = Operator::query()->create([
            'company_id' => $company->id,
            'name' => 'Gran Operator',
            'email' => 'gran-op@example.test',
            'dni' => 'GRAN-OP-1',
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $this->actingAs($user, 'sanctum');

        $planningId = (int) $this->postJson('/api/plannings', [
            'name' => 'Gran week',
            'date_from' => '2026-02-01',
            'date_to' => '2026-02-07',
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/plannings/{$planningId}/assign-operator", [
            'operator_id' => $operator->id,
        ])->assertOk();

        $workModuleId = (int) $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Granularity módulo',
            'scheduled_date' => '2026-02-03',
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/work-modules/{$workModuleId}/assignments", [
            'task_id' => $subTaskA->id,
            'operator_id' => $operator->id,
        ])->assertCreated();

        $this->postJson("/api/work-modules/{$workModuleId}/assignments", [
            'task_id' => $subTaskB->id,
            'operator_id' => $operator->id,
        ])->assertCreated();

        $this->getJson("/api/plannings/{$planningId}/full")
            ->assertOk()
            ->assertJsonCount(2, 'data.work_modules.0.assignments');
    }

    public function test_same_subtask_cannot_be_assigned_twice_same_date_same_company(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $companyRepo = new CompanyRepository;
        $locationRepo = new LocationRepository;
        $areaRepo = new AreaRepository;
        $workPlanRepo = new WorkPlanRepository;
        $subTaskRepo = new SubTaskRepository;

        $company = $companyRepo->findOrCreateByName('Dup Co');
        $location = $locationRepo->findOrCreateForCompany($company, 'Dup Loc');
        $area = $areaRepo->findOrCreateForLocation($location, 'Dup Area');

        $workPlanType = WorkPlanType::query()->where('slug', 'planner-import')->firstOrFail();
        $importTask = Task::query()->where('name', 'Tareas importadas')->firstOrFail();

        $workPlan = $workPlanRepo->createWithIngestion(
            $company,
            $workPlanType,
            'Dup plan',
            (string) Str::ulid(),
        );

        $subTask = $subTaskRepo->findOrCreateByNameForTask($importTask, 'Dup sub');

        PlanItem::query()->create([
            'work_plan_id' => $workPlan->id,
            'area_id' => $area->id,
            'sub_task_id' => $subTask->id,
            'measure_value' => null,
            'unit_of_measure_id' => null,
        ]);

        $user = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'dup-user@example.test',
        ]);

        $operator = Operator::query()->create([
            'company_id' => $company->id,
            'name' => 'Dup Operator',
            'email' => 'dup-op@example.test',
            'dni' => 'DUP-OP-1',
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $this->actingAs($user, 'sanctum');

        $planningId = (int) $this->postJson('/api/plannings', [
            'name' => 'Dup week',
            'date_from' => '2026-02-10',
            'date_to' => '2026-02-16',
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/plannings/{$planningId}/assign-operator", [
            'operator_id' => $operator->id,
        ])->assertOk();

        $moduleA = (int) $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Módulo A',
            'scheduled_date' => '2026-02-11',
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated()->json('data.id');

        $moduleB = (int) $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Módulo B',
            'scheduled_date' => '2026-02-11',
            'duration_hours' => WorkModule::DURATION_EIGHT_HOURS,
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/work-modules/{$moduleA}/assignments", [
            'task_id' => $subTask->id,
            'operator_id' => $operator->id,
        ])->assertCreated();

        $dup = $this->postJson("/api/work-modules/{$moduleB}/assignments", [
            'task_id' => $subTask->id,
            'operator_id' => $operator->id,
        ]);

        $dup->assertStatus(422);
        $this->assertStringNotContainsString('SQLSTATE', $dup->getContent());
        $this->assertStringNotContainsString('Duplicate entry', $dup->getContent());
        $dup->assertJsonValidationErrors(['task_id'], 'error.details');
    }

    public function test_planning_full_includes_work_module_operator_id_and_assignment_sub_task_id(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $companyRepo = new CompanyRepository;
        $locationRepo = new LocationRepository;
        $areaRepo = new AreaRepository;
        $workPlanRepo = new WorkPlanRepository;
        $subTaskRepo = new SubTaskRepository;

        $company = $companyRepo->findOrCreateByName('Full Json Co');
        $location = $locationRepo->findOrCreateForCompany($company, 'Full Loc');
        $area = $areaRepo->findOrCreateForLocation($location, 'Full Area');

        $workPlanType = WorkPlanType::query()->where('slug', 'planner-import')->firstOrFail();
        $importTask = Task::query()->where('name', 'Tareas importadas')->firstOrFail();

        $workPlan = $workPlanRepo->createWithIngestion(
            $company,
            $workPlanType,
            'Full plan',
            (string) Str::ulid(),
        );

        $subTask = $subTaskRepo->findOrCreateByNameForTask($importTask, 'Full catalog sub');

        $planItem = PlanItem::query()->create([
            'work_plan_id' => $workPlan->id,
            'area_id' => $area->id,
            'sub_task_id' => $subTask->id,
            'measure_value' => null,
            'unit_of_measure_id' => null,
        ]);

        $frequencyId = DB::table('frequencies')
            ->where('name', PlannerImportBaselineSeeder::PLANNER_IMPORT_FREQUENCY_NAME)
            ->whereNull('deleted_at')
            ->value('id');
        $this->assertNotNull($frequencyId);
        $now = now();
        DB::table('plan_item_task_configs')->insert([
            'plan_item_id' => $planItem->id,
            'sort_order' => 0,
            'frequency_id' => $frequencyId,
            'intensity_id' => null,
            'duration_minutes' => null,
            'duration_seconds' => 120,
            'times_per_week' => 5,
            'corrective_config' => null,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        ]);

        $user = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'full-json-user@example.test',
        ]);

        $operator = Operator::query()->create([
            'company_id' => $company->id,
            'name' => 'Full Json Op',
            'email' => 'full-json-op@example.test',
            'dni' => 'FULL-JSON-OP',
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $this->actingAs($user, 'sanctum');

        $planningId = (int) $this->postJson('/api/plannings', [
            'name' => 'Full json week',
            'date_from' => '2026-03-01',
            'date_to' => '2026-03-07',
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/plannings/{$planningId}/assign-operator", [
            'operator_id' => $operator->id,
        ])->assertOk();

        $workModuleId = (int) $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Full json módulo',
            'scheduled_date' => '2026-03-02',
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated()->json('data.id');

        $create = $this->postJson("/api/work-modules/{$workModuleId}/assignments", [
            'task_id' => $subTask->id,
            'operator_id' => $operator->id,
        ])->assertCreated();

        $create->assertJsonPath('data.sub_task_id', $subTask->id);
        $create->assertJsonPath('data.task_id', $importTask->id);

        $full = $this->getJson("/api/plannings/{$planningId}/full")->assertOk();

        $tree = $full->json('data');
        $this->assertArrayHasKey('operator_id', $tree['work_modules'][0]);
        $full->assertJsonPath('data.schema_version', 6);
        $full->assertJsonPath('data.work_modules.0.functional_name', 'Full json módulo');
        $full->assertJsonPath('data.work_modules.0.position', 0);
        $full->assertJsonPath('data.work_modules.0.assignments.0.sub_task_id', $subTask->id);
        $full->assertJsonPath('data.work_modules.0.assignments.0.task_id', $importTask->id);
        $full->assertJsonPath('data.work_modules.0.assignments.0.task_name', $importTask->name);
        $full->assertJsonPath('data.work_modules.0.assignments.0.scheduled_date', '2026-03-02');
        $full->assertJsonPath('data.work_modules.0.assignments.0.work_module_id', $workModuleId);
        $full->assertJsonPath('data.work_modules.0.assignments.0.tiempoPorVez', 120);
        $full->assertJsonPath('data.work_modules.0.assignments.0.frecuencia', 5);
        $full->assertJsonPath('data.work_modules.0.assignments.0.position', 0);
        $this->assertSame($subTask->name, $tree['work_modules'][0]['assignments'][0]['sub_task_name']);
    }

    public function test_planning_full_bulk_assignment_has_null_sub_task_and_parent_task_identity(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $companyRepo = new CompanyRepository;
        $locationRepo = new LocationRepository;
        $areaRepo = new AreaRepository;
        $workPlanRepo = new WorkPlanRepository;
        $subTaskRepo = new SubTaskRepository;

        $company = $companyRepo->findOrCreateByName('Bulk Full Co');
        $location = $locationRepo->findOrCreateForCompany($company, 'Bulk Loc');
        $area = $areaRepo->findOrCreateForLocation($location, 'Bulk Area');

        $workPlanType = WorkPlanType::query()->where('slug', 'planner-import')->firstOrFail();
        $importTask = Task::query()->where('name', 'Tareas importadas')->firstOrFail();

        $workPlan = $workPlanRepo->createWithIngestion(
            $company,
            $workPlanType,
            'Bulk full plan',
            (string) Str::ulid(),
        );

        $bulkCatalogSub = $subTaskRepo->findOrCreateByNameForTask($importTask, 'Bulk catalog sub');

        PlanItem::query()->create([
            'work_plan_id' => $workPlan->id,
            'area_id' => $area->id,
            'sub_task_id' => $bulkCatalogSub->id,
            'measure_value' => null,
            'unit_of_measure_id' => null,
        ]);

        $user = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'bulk-full-user@example.test',
        ]);

        $operator = Operator::query()->create([
            'company_id' => $company->id,
            'name' => 'Bulk Full Op',
            'email' => 'bulk-full-op@example.test',
            'dni' => 'BULK-FULL-OP',
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $this->actingAs($user, 'sanctum');

        $planningId = (int) $this->postJson('/api/plannings', [
            'name' => 'Bulk full week',
            'date_from' => '2026-04-01',
            'date_to' => '2026-04-07',
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/plannings/{$planningId}/assign-operator", [
            'operator_id' => $operator->id,
        ])->assertOk();

        $workModuleId = (int) $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Bulk full módulo',
            'scheduled_date' => '2026-04-02',
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated()->json('data.id');

        $this->postJson('/api/assignments/bulk', [
            'date_from' => '2026-04-02',
            'date_to' => '2026-04-02',
            'assignments' => [
                [
                    'task_id' => $importTask->id,
                    'scheduled_date' => '2026-04-02',
                    'operator_id' => $operator->id,
                    'work_module_id' => $workModuleId,
                ],
            ],
        ])->assertOk();

        $full = $this->getJson("/api/plannings/{$planningId}/full")->assertOk();

        $full->assertJsonPath('data.work_modules.0.assignments.0.task_id', $importTask->id);
        $full->assertJsonPath('data.work_modules.0.assignments.0.sub_task_id', null);
        $full->assertJsonPath('data.work_modules.0.assignments.0.task_name', $importTask->name);
        $full->assertJsonPath('data.work_modules.0.assignments.0.sub_task_name', null);
        $full->assertJsonPath('data.work_modules.0.assignments.0.scheduled_date', '2026-04-02');
        $full->assertJsonPath('data.work_modules.0.assignments.0.work_module_id', $workModuleId);
        $full->assertJsonPath('data.work_modules.0.assignments.0.source', Assignment::SOURCE_BULK);
        $full->assertJsonPath('data.work_modules.0.assignments.0.tiempoPorVez', 0);
        $full->assertJsonPath('data.work_modules.0.assignments.0.frecuencia', 0);
        $full->assertJsonPath('data.work_modules.0.assignments.0.position', null);
    }
}
