<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Company;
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

class AssignmentExecutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_start_valid_assignment_sets_in_progress_and_started_at(): void
    {
        $assignmentId = $this->createPendingAssignmentViaApi();

        $response = $this->postJson("/api/assignments/{$assignmentId}/start");

        $response->assertOk()
            ->assertJsonPath('data.status', Assignment::STATUS_IN_PROGRESS)
            ->assertJsonPath('data.id', $assignmentId);

        $this->assertNotNull($response->json('data.started_at'));
        $this->assertNull($response->json('data.completed_at'));

        $this->assertDatabaseHas('assignments', [
            'id' => $assignmentId,
            'status' => Assignment::STATUS_IN_PROGRESS,
        ]);

        $row = Assignment::query()->findOrFail($assignmentId);
        $this->assertNotNull($row->started_at);
        $this->assertNull($row->completed_at);
    }

    public function test_complete_valid_assignment_sets_completed_and_completed_at(): void
    {
        $assignmentId = $this->createPendingAssignmentViaApi();

        $this->postJson("/api/assignments/{$assignmentId}/start")->assertOk();

        $response = $this->postJson("/api/assignments/{$assignmentId}/complete");

        $response->assertOk()
            ->assertJsonPath('data.status', Assignment::STATUS_COMPLETED)
            ->assertJsonPath('data.id', $assignmentId);

        $this->assertNotNull($response->json('data.started_at'));
        $this->assertNotNull($response->json('data.completed_at'));

        $this->assertDatabaseHas('assignments', [
            'id' => $assignmentId,
            'status' => Assignment::STATUS_COMPLETED,
        ]);

        $row = Assignment::query()->findOrFail($assignmentId);
        $this->assertNotNull($row->started_at);
        $this->assertNotNull($row->completed_at);
    }

    public function test_start_when_already_in_progress_returns_422(): void
    {
        $assignmentId = $this->createPendingAssignmentViaApi();

        $this->postJson("/api/assignments/{$assignmentId}/start")->assertOk();

        $response = $this->postJson("/api/assignments/{$assignmentId}/start");

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_complete_when_pending_returns_422(): void
    {
        $assignmentId = $this->createPendingAssignmentViaApi();

        $response = $this->postJson("/api/assignments/{$assignmentId}/complete");

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    public function test_start_assignment_from_other_company_returns_404(): void
    {
        $this->createPendingAssignmentViaApi();

        $importTask = Task::query()->where('name', 'Tareas importadas')->firstOrFail();

        $otherCompany = Company::query()->create(['name' => 'Exec Tenant B']);
        $otherOperator = Operator::query()->create([
            'company_id' => $otherCompany->id,
            'name' => 'Other Op',
            'email' => 'other-op-exec@example.test',
            'dni' => 'EXEC-B-OP',
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $foreignAssignment = Assignment::query()->create([
            'company_id' => $otherCompany->id,
            'work_module_id' => null,
            'task_id' => $importTask->id,
            'source' => Assignment::SOURCE_BULK,
            'operator_id' => $otherOperator->id,
            'scheduled_date' => '2026-06-15',
            'status' => Assignment::STATUS_PENDING,
        ]);

        $this->createPendingAssignmentViaApi();

        $response = $this->postJson("/api/assignments/{$foreignAssignment->id}/start");

        $response->assertNotFound();
    }

    /**
     * Crea planning + módulo + asignación vía API; deja al usuario autenticado con Sanctum.
     */
    private function createPendingAssignmentViaApi(): int
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $companyRepo = new CompanyRepository;
        $locationRepo = new LocationRepository;
        $areaRepo = new AreaRepository;
        $workPlanRepo = new WorkPlanRepository;
        $subTaskRepo = new SubTaskRepository;

        $company = $companyRepo->findOrCreateByName('Exec Test Co');
        $location = $locationRepo->findOrCreateForCompany($company, 'Exec Loc');
        $area = $areaRepo->findOrCreateForLocation($location, 'Exec Area');

        $workPlanType = WorkPlanType::query()->where('slug', 'planner-import')->firstOrFail();
        $importTask = Task::query()->where('name', 'Tareas importadas')->firstOrFail();

        $workPlan = $workPlanRepo->createWithIngestion(
            $company,
            $workPlanType,
            'Exec plan',
            (string) Str::ulid(),
        );

        $subTask = $subTaskRepo->findOrCreateByNameForTask($importTask, 'Exec catalog subtask');

        PlanItem::query()->create([
            'work_plan_id' => $workPlan->id,
            'area_id' => $area->id,
            'sub_task_id' => $subTask->id,
            'measure_value' => null,
            'unit_of_measure_id' => null,
        ]);

        $user = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'exec-user@example.test',
        ]);

        $operator = Operator::query()->create([
            'company_id' => $company->id,
            'name' => 'Exec Operator',
            'email' => 'exec-op@example.test',
            'dni' => 'EXEC-A-OP',
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $this->actingAs($user, 'sanctum');

        $planningId = (int) $this->postJson('/api/plannings', [
            'name' => 'Exec week',
            'date_from' => '2026-03-01',
            'date_to' => '2026-03-07',
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/plannings/{$planningId}/assign-operator", [
            'operator_id' => $operator->id,
        ])->assertOk();

        $workModuleId = (int) $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Módulo ejecución',
            'scheduled_date' => '2026-03-02',
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated()->json('data.id');

        $assignmentId = (int) $this->postJson("/api/work-modules/{$workModuleId}/assignments", [
            'task_id' => $subTask->id,
            'operator_id' => $operator->id,
        ])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('assignments', [
            'id' => $assignmentId,
            'status' => Assignment::STATUS_PENDING,
        ]);

        return $assignmentId;
    }
}
