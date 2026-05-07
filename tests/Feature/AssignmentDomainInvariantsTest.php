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
use App\Services\AssignmentService;
use Database\Seeders\PlannerImportBaselineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AssignmentDomainInvariantsTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_create_rejects_missing_catalog_subtask_id(): void
    {
        $ctx = $this->buildManualContext('Inv A', '2026-07-01');

        $this->actingAs($ctx['user'], 'sanctum');

        $module = $ctx['workModule'];
        $operator = $ctx['operator'];

        try {
            app(AssignmentService::class)->createForWorkModule($module, [
                'task_id' => 0,
                'operator_id' => $operator->id,
            ]);
            $this->fail('Expected ValidationException for invalid catalog subtask id.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('task_id', $e->errors());
            $this->assertSame(
                'Manual assignments require a sub_task_id.',
                $e->errors()['task_id'][0]
            );
        }
    }

    public function test_bulk_payload_rejects_sub_task_id_field(): void
    {
        $ctx = $this->buildManualContext('Inv B', '2026-07-02');

        $importTask = $ctx['importTask'];
        $operator = $ctx['operator'];

        $this->actingAs($ctx['user'], 'sanctum');

        $this->postJson('/api/assignments/bulk', [
            'date_from' => '2026-07-02',
            'date_to' => '2026-07-02',
            'assignments' => [
                [
                    'task_id' => $importTask->id,
                    'scheduled_date' => '2026-07-02',
                    'operator_id' => $operator->id,
                    'sub_task_id' => 999,
                ],
            ],
        ])
            ->assertStatus(422)
            ->assertJsonFragment(['Bulk assignments cannot include a sub_task_id.']);
    }

    public function test_bulk_sync_cannot_update_manual_assignment_by_id(): void
    {
        $ctx = $this->buildManualContext('Inv C', '2026-07-03');

        $this->actingAs($ctx['user'], 'sanctum');

        $manual = Assignment::query()->findOrFail($ctx['manualAssignmentId']);
        $importTask = $ctx['importTask'];
        $operator = $ctx['operator'];

        $this->postJson('/api/assignments/bulk', [
            'date_from' => '2026-07-03',
            'date_to' => '2026-07-03',
            'assignments' => [
                [
                    'id' => $manual->id,
                    'task_id' => (int) $importTask->id,
                    'scheduled_date' => '2026-07-03',
                    'operator_id' => $operator->id,
                ],
            ],
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['assignment'])
            ->assertJsonFragment(['Bulk sync cannot modify manual assignments.']);
    }

    /**
     * @return array{
     *   company: \App\Models\Company,
     *   user: User,
     *   operator: Operator,
     *   importTask: Task,
     *   workModule: WorkModule,
     *   manualAssignmentId: int
     * }
     */
    private function buildManualContext(string $companyName, string $scheduledDate): array
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $companyRepo = new CompanyRepository;
        $locationRepo = new LocationRepository;
        $areaRepo = new AreaRepository;
        $workPlanRepo = new WorkPlanRepository;
        $subTaskRepo = new SubTaskRepository;

        $company = $companyRepo->findOrCreateByName($companyName);
        $location = $locationRepo->findOrCreateForCompany($company, 'Inv Loc');
        $area = $areaRepo->findOrCreateForLocation($location, 'Inv Area');

        $workPlanType = WorkPlanType::query()->where('slug', 'planner-import')->firstOrFail();
        $importTask = Task::query()->where('name', 'Tareas importadas')->firstOrFail();

        $workPlan = $workPlanRepo->createWithIngestion(
            $company,
            $workPlanType,
            'Inv plan',
            (string) Str::ulid(),
        );

        $subTask = $subTaskRepo->findOrCreateByNameForTask($importTask, 'Inv sub '.$companyName);

        PlanItem::query()->create([
            'work_plan_id' => $workPlan->id,
            'area_id' => $area->id,
            'sub_task_id' => $subTask->id,
            'measure_value' => null,
            'unit_of_measure_id' => null,
        ]);

        $user = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'inv-'.strtolower(preg_replace('/\s+/', '-', $companyName)).'@example.test',
        ]);

        $operator = Operator::query()->create([
            'company_id' => $company->id,
            'name' => 'Inv Op',
            'email' => 'inv-op-'.$company->id.'@example.test',
            'dni' => 'INV-'.$company->id,
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $this->actingAs($user, 'sanctum');

        $planningId = (int) $this->postJson('/api/plannings', [
            'name' => 'Inv week',
            'date_from' => $scheduledDate,
            'date_to' => $scheduledDate,
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/plannings/{$planningId}/assign-operator", [
            'operator_id' => $operator->id,
        ])->assertOk();

        $workModuleId = (int) $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Módulo invariantes',
            'scheduled_date' => $scheduledDate,
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated()->json('data.id');

        $workModule = WorkModule::query()->findOrFail($workModuleId);

        $manualAssignmentId = (int) $this->postJson("/api/work-modules/{$workModuleId}/assignments", [
            'task_id' => $subTask->id,
            'operator_id' => $operator->id,
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('assignments', [
            'id' => $manualAssignmentId,
            'source' => Assignment::SOURCE_MANUAL,
        ]);

        return [
            'company' => $company,
            'user' => $user,
            'operator' => $operator,
            'importTask' => $importTask,
            'workModule' => $workModule,
            'manualAssignmentId' => $manualAssignmentId,
        ];
    }
}
