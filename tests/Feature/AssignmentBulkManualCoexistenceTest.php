<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Operator;
use App\Models\PlanItem;
use App\Models\Task;
use App\Models\TaskGroup;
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

class AssignmentBulkManualCoexistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_sync_does_not_delete_manual_assignments_when_payload_omits_them(): void
    {
        $ctx = $this->seedPlanningWithManualAssignment('Coexist A', '2026-06-10');

        $this->actingAs($ctx['user'], 'sanctum');

        $this->postJson('/api/assignments/bulk', [
            'date_from' => '2026-06-10',
            'date_to' => '2026-06-10',
            'assignments' => [
                [
                    'task_id' => $ctx['importTask']->id,
                    'scheduled_date' => '2026-06-10',
                    'operator_id' => $ctx['operator']->id,
                    'work_module_id' => $ctx['workModuleId'],
                ],
            ],
        ])->assertOk();

        $this->postJson('/api/assignments/bulk', [
            'date_from' => '2026-06-10',
            'date_to' => '2026-06-10',
            'assignments' => [],
        ])->assertOk();

        $manual = Assignment::query()->findOrFail($ctx['manualAssignmentId']);
        $this->assertNull($manual->deleted_at);
        $this->assertSame(Assignment::SOURCE_MANUAL, $manual->source);

        $this->assertSame(
            0,
            Assignment::query()
                ->where('company_id', $ctx['company']->id)
                ->where('scheduled_date', '2026-06-10')
                ->where('source', Assignment::SOURCE_BULK)
                ->whereNull('deleted_at')
                ->count()
        );
    }

    public function test_bulk_sync_soft_deletes_only_omitted_bulk_owned_rows(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $company = (new CompanyRepository)->findOrCreateByName('Coexist B');
        $user = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'coexist-b@example.test',
        ]);
        $operator = Operator::query()->create([
            'company_id' => $company->id,
            'name' => 'Op B',
            'email' => 'op-b@example.test',
            'dni' => 'COEX-B',
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $group = TaskGroup::query()->create(['name' => 'Coexist B group', 'description' => null]);
        $taskA = Task::query()->create([
            'task_group_id' => $group->id,
            'name' => 'Coexist B task A',
            'abbreviation' => 'CBA',
            'description' => null,
        ]);
        $taskB = Task::query()->create([
            'task_group_id' => $group->id,
            'name' => 'Coexist B task B',
            'abbreviation' => 'CBB',
            'description' => null,
        ]);

        $this->actingAs($user, 'sanctum');

        $this->postJson('/api/assignments/bulk', [
            'date_from' => '2026-06-20',
            'date_to' => '2026-06-20',
            'assignments' => [
                [
                    'task_id' => $taskA->id,
                    'scheduled_date' => '2026-06-20',
                    'operator_id' => $operator->id,
                ],
                [
                    'task_id' => $taskB->id,
                    'scheduled_date' => '2026-06-20',
                    'operator_id' => $operator->id,
                ],
            ],
        ])->assertOk();

        $idA = (int) Assignment::query()
            ->where('company_id', $company->id)
            ->where('task_id', $taskA->id)
            ->whereDate('scheduled_date', '2026-06-20')
            ->where('source', Assignment::SOURCE_BULK)
            ->value('id');

        $idB = (int) Assignment::query()
            ->where('company_id', $company->id)
            ->where('task_id', $taskB->id)
            ->whereDate('scheduled_date', '2026-06-20')
            ->where('source', Assignment::SOURCE_BULK)
            ->value('id');

        $this->postJson('/api/assignments/bulk', [
            'date_from' => '2026-06-20',
            'date_to' => '2026-06-20',
            'assignments' => [
                [
                    'task_id' => $taskA->id,
                    'scheduled_date' => '2026-06-20',
                    'operator_id' => $operator->id,
                ],
            ],
        ])->assertOk();

        $this->assertNull(Assignment::withTrashed()->find($idA)?->deleted_at);
        $this->assertNotNull(Assignment::withTrashed()->find($idB)?->deleted_at);
    }

    public function test_work_module_delete_blocked_when_active_assignments_exist(): void
    {
        $ctx = $this->seedPlanningWithManualAssignment('Coexist C', '2026-06-11');

        $this->actingAs($ctx['user'], 'sanctum');

        $this->deleteJson("/api/work-modules/{$ctx['workModuleId']}")
            ->assertStatus(422)
            ->assertJsonValidationErrors(['work_module']);
    }

    public function test_manual_assignment_persists_source_manual(): void
    {
        $ctx = $this->seedPlanningWithManualAssignment('Coexist D', '2026-06-12');

        $row = Assignment::query()->findOrFail($ctx['manualAssignmentId']);
        $this->assertSame(Assignment::SOURCE_MANUAL, $row->source);
    }

    public function test_bulk_created_assignment_persists_source_bulk(): void
    {
        $ctx = $this->seedPlanningWithManualAssignment('Coexist E', '2026-06-13');

        $this->actingAs($ctx['user'], 'sanctum');

        $this->postJson('/api/assignments/bulk', [
            'date_from' => '2026-06-13',
            'date_to' => '2026-06-13',
            'assignments' => [
                [
                    'task_id' => $ctx['importTask']->id,
                    'scheduled_date' => '2026-06-13',
                    'operator_id' => $ctx['operator']->id,
                    'work_module_id' => $ctx['workModuleId'],
                ],
            ],
        ])->assertOk();

        $bulk = Assignment::query()
            ->where('company_id', $ctx['company']->id)
            ->where('source', Assignment::SOURCE_BULK)
            ->whereDate('scheduled_date', '2026-06-13')
            ->firstOrFail();

        $this->assertSame(Assignment::SOURCE_BULK, $bulk->source);
        $this->assertNull($bulk->sub_task_id);
    }

    /**
     * @return array{
     *   company: \App\Models\Company,
     *   user: User,
     *   operator: Operator,
     *   importTask: Task,
     *   workModuleId: int,
     *   manualAssignmentId: int
     * }
     */
    private function seedPlanningWithManualAssignment(string $companyName, string $scheduledDate): array
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $companyRepo = new CompanyRepository;
        $locationRepo = new LocationRepository;
        $areaRepo = new AreaRepository;
        $workPlanRepo = new WorkPlanRepository;
        $subTaskRepo = new SubTaskRepository;

        $company = $companyRepo->findOrCreateByName($companyName);
        $location = $locationRepo->findOrCreateForCompany($company, 'Coexist Loc');
        $area = $areaRepo->findOrCreateForLocation($location, 'Coexist Area');

        $workPlanType = WorkPlanType::query()->where('slug', 'planner-import')->firstOrFail();
        $importTask = Task::query()->where('name', 'Tareas importadas')->firstOrFail();

        $workPlan = $workPlanRepo->createWithIngestion(
            $company,
            $workPlanType,
            'Coexist plan',
            (string) Str::ulid(),
        );

        $subTask = $subTaskRepo->findOrCreateByNameForTask($importTask, 'Coexist sub '.$companyName);

        PlanItem::query()->create([
            'work_plan_id' => $workPlan->id,
            'area_id' => $area->id,
            'sub_task_id' => $subTask->id,
            'measure_value' => null,
            'unit_of_measure_id' => null,
        ]);

        $user = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'coexist-'.strtolower(preg_replace('/\s+/', '-', $companyName)).'@example.test',
        ]);

        $operator = Operator::query()->create([
            'company_id' => $company->id,
            'name' => 'Coexist Op',
            'email' => 'coexist-op-'.$company->id.'@example.test',
            'dni' => 'COEX-'.$company->id,
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $this->actingAs($user, 'sanctum');

        $planningId = (int) $this->postJson('/api/plannings', [
            'name' => 'Coexist week',
            'date_from' => $scheduledDate,
            'date_to' => $scheduledDate,
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/plannings/{$planningId}/assign-operator", [
            'operator_id' => $operator->id,
        ])->assertOk();

        $workModuleId = (int) $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Coexist módulo',
            'scheduled_date' => $scheduledDate,
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated()->json('data.id');

        $manualAssignmentId = (int) $this->postJson("/api/work-modules/{$workModuleId}/assignments", [
            'task_id' => $subTask->id,
            'operator_id' => $operator->id,
        ])->assertCreated()->json('data.id');

        return [
            'company' => $company,
            'user' => $user,
            'operator' => $operator,
            'importTask' => $importTask,
            'workModuleId' => $workModuleId,
            'manualAssignmentId' => $manualAssignmentId,
        ];
    }
}
