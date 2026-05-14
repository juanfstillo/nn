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

    public function test_manual_create_allows_missing_operator_in_draft_planning_module(): void
    {
        $ctx = $this->buildManualContext('Inv Draft No Op', '2026-07-04', 'draft', false, false);

        $this->actingAs($ctx['user'], 'sanctum');

        $response = $this->postJson("/api/work-modules/{$ctx['workModule']->id}/assignments", [
            'task_id' => $ctx['subTask']->id,
        ])->assertCreated();

        $assignmentId = (int) $response->json('data.id');
        $response->assertJsonPath('data.operator_id', null);

        $this->assertDatabaseHas('assignments', [
            'id' => $assignmentId,
            'operator_id' => null,
        ]);
    }

    public function test_manual_create_rejects_missing_operator_in_active_planning_module(): void
    {
        $ctx = $this->buildManualContext('Inv Active No Op', '2026-07-05', 'active', false, false);

        $this->actingAs($ctx['user'], 'sanctum');

        $this->postJson("/api/work-modules/{$ctx['workModule']->id}/assignments", [
            'task_id' => $ctx['subTask']->id,
        ])->assertStatus(422);
    }

    public function test_move_assignment_between_draft_modules_without_operators_succeeds(): void
    {
        $ctx = $this->buildManualContext('Inv Draft Move', '2026-07-06', 'draft', false, false);
        $this->actingAs($ctx['user'], 'sanctum');

        $sourceModuleId = (int) $ctx['workModule']->id;
        $targetModuleId = (int) $this->postJson("/api/plannings/{$ctx['planningId']}/work-modules", [
            'functional_name' => 'Módulo destino sin operador',
            'scheduled_date' => '2026-07-06',
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated()->json('data.id');

        $assignmentId = (int) $this->postJson("/api/work-modules/{$sourceModuleId}/assignments", [
            'task_id' => $ctx['subTask']->id,
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/assignments/{$assignmentId}/move", [
            'work_module_id' => $targetModuleId,
        ])
            ->assertOk()
            ->assertJsonPath('data.id', $assignmentId)
            ->assertJsonPath('data.work_module_id', $targetModuleId)
            ->assertJsonPath('data.operator_id', null);

        $this->assertDatabaseHas('assignments', [
            'id' => $assignmentId,
            'work_module_id' => $targetModuleId,
            'operator_id' => null,
        ]);
    }

    public function test_full_payload_is_null_safe_for_draft_assignment_without_operator(): void
    {
        $ctx = $this->buildManualContext('Inv Draft Full', '2026-07-07', 'draft', false, false);
        $this->actingAs($ctx['user'], 'sanctum');

        $this->postJson("/api/work-modules/{$ctx['workModule']->id}/assignments", [
            'task_id' => $ctx['subTask']->id,
        ])->assertCreated();

        $this->getJson("/api/plannings/{$ctx['planningId']}/full")
            ->assertOk()
            ->assertJsonPath('data.work_modules.0.operator_id', null)
            ->assertJsonPath('data.work_modules.0.assignments.0.operator_id', null);
    }

    public function test_delete_assignment_returns_204_soft_deletes_and_full_excludes_it(): void
    {
        $ctx = $this->buildManualContext('Inv Delete Snapshot', '2026-07-08', 'draft', false, false);
        $this->actingAs($ctx['user'], 'sanctum');

        $assignmentId = (int) $this->postJson("/api/work-modules/{$ctx['workModule']->id}/assignments", [
            'task_id' => $ctx['subTask']->id,
        ])->assertCreated()->json('data.id');

        $this->deleteJson("/api/assignments/{$assignmentId}")->assertNoContent();

        $this->assertSoftDeleted('assignments', ['id' => $assignmentId]);

        $this->getJson("/api/plannings/{$ctx['planningId']}/full")
            ->assertOk()
            ->assertJsonCount(0, 'data.work_modules.0.assignments');
    }

    public function test_draft_status_transition_to_non_draft_rejects_when_operatorless_assignments_exist(): void
    {
        $ctx = $this->buildManualContext('Inv Transition Block', '2026-07-09', 'draft', false, false);
        $this->actingAs($ctx['user'], 'sanctum');

        $this->postJson("/api/work-modules/{$ctx['workModule']->id}/assignments", [
            'task_id' => $ctx['subTask']->id,
        ])->assertCreated();

        $this->putJson("/api/plannings/{$ctx['planningId']}", [
            'status' => 'active',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_draft_status_transition_to_non_draft_succeeds_after_operator_assignment(): void
    {
        $ctx = $this->buildManualContext('Inv Transition Ok', '2026-07-10', 'draft', false, false);
        $this->actingAs($ctx['user'], 'sanctum');

        $assignmentId = (int) $this->postJson("/api/work-modules/{$ctx['workModule']->id}/assignments", [
            'task_id' => $ctx['subTask']->id,
        ])->assertCreated()->json('data.id');

        Assignment::query()->whereKey($assignmentId)->update(['operator_id' => $ctx['operator']->id]);

        $this->putJson("/api/plannings/{$ctx['planningId']}", [
            'status' => 'active',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        $this->getJson("/api/plannings/{$ctx['planningId']}/full")->assertOk();
    }

    public function test_draft_update_without_status_change_remains_allowed_with_operatorless_assignments(): void
    {
        $ctx = $this->buildManualContext('Inv Draft Update', '2026-07-11', 'draft', false, false);
        $this->actingAs($ctx['user'], 'sanctum');

        $this->postJson("/api/work-modules/{$ctx['workModule']->id}/assignments", [
            'task_id' => $ctx['subTask']->id,
        ])->assertCreated();

        $this->putJson("/api/plannings/{$ctx['planningId']}", [
            'name' => 'Inv draft updated',
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.name', 'Inv draft updated');
    }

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
     *   planningId: int,
     *   importTask: Task,
     *   subTask: \App\Models\SubTask,
     *   workModule: WorkModule,
     *   manualAssignmentId: int|null
     * }
     */
    private function buildManualContext(
        string $companyName,
        string $scheduledDate,
        string $planningStatus = 'draft',
        bool $assignPlanningOperator = true,
        bool $createManualAssignment = true,
    ): array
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
            'status' => $planningStatus,
        ])->assertCreated()->json('data.id');

        if ($assignPlanningOperator) {
            $this->postJson("/api/plannings/{$planningId}/assign-operator", [
                'operator_id' => $operator->id,
            ])->assertOk();
        }

        $workModuleId = (int) $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Módulo invariantes',
            'scheduled_date' => $scheduledDate,
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated()->json('data.id');

        $workModule = WorkModule::query()->findOrFail($workModuleId);

        $manualAssignmentId = null;
        if ($createManualAssignment) {
            $manualAssignmentId = (int) $this->postJson("/api/work-modules/{$workModuleId}/assignments", [
                'task_id' => $subTask->id,
                'operator_id' => $operator->id,
            ])->assertCreated()->json('data.id');

            $this->assertDatabaseHas('assignments', [
                'id' => $manualAssignmentId,
                'source' => Assignment::SOURCE_MANUAL,
            ]);
        }

        return [
            'company' => $company,
            'user' => $user,
            'operator' => $operator,
            'planningId' => $planningId,
            'importTask' => $importTask,
            'subTask' => $subTask,
            'workModule' => $workModule,
            'manualAssignmentId' => $manualAssignmentId,
        ];
    }
}
