<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Operator;
use App\Models\PlanItem;
use App\Models\Planning;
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
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlanningWeekDuplicationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{
     *     user: User,
     *     company: \App\Models\Company,
     *     operator: Operator,
     *     planningId: int,
     *     workModuleId: int,
     *     assignmentId: int,
     *     importTask: Task,
     *     subTask: \App\Models\SubTask
     * }
     */
    private function seedPlanningWithModuleAndManualAssignment(string $scheduledDate, ?string $periodicityType = null): array
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $companyRepo = new CompanyRepository;
        $locationRepo = new LocationRepository;
        $areaRepo = new AreaRepository;
        $workPlanRepo = new WorkPlanRepository;
        $subTaskRepo = new SubTaskRepository;

        $company = $companyRepo->findOrCreateByName('Week Dup Co');
        $location = $locationRepo->findOrCreateForCompany($company, 'Week Loc');
        $area = $areaRepo->findOrCreateForLocation($location, 'Week Area');

        $workPlanType = WorkPlanType::query()->where('slug', 'planner-import')->firstOrFail();
        $importTask = Task::query()->where('name', 'Tareas importadas')->firstOrFail();

        $workPlan = $workPlanRepo->createWithIngestion(
            $company,
            $workPlanType,
            'Week plan',
            (string) Str::ulid(),
        );

        $subTask = $subTaskRepo->findOrCreateByNameForTask($importTask, 'Week subtask');

        PlanItem::query()->create([
            'work_plan_id' => $workPlan->id,
            'area_id' => $area->id,
            'sub_task_id' => $subTask->id,
            'measure_value' => null,
            'unit_of_measure_id' => null,
        ]);

        $user = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'week-dup@example.test',
        ]);

        $operator = Operator::query()->create([
            'company_id' => $company->id,
            'name' => 'Week Op',
            'email' => 'week-op@example.test',
            'dni' => 'WEEK-OP',
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $this->actingAs($user, 'sanctum');

        $planningId = (int) $this->postJson('/api/plannings', [
            'name' => 'Semana base',
            'date_from' => '2026-05-04',
            'date_to' => '2026-05-10',
            'status' => 'active',
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/plannings/{$planningId}/assign-operator", [
            'operator_id' => $operator->id,
        ])->assertOk();

        $workModuleId = (int) $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Módulo mañana',
            'scheduled_date' => $scheduledDate,
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated()->json('data.id');

        $assignmentPayload = [
            'task_id' => $subTask->id,
            'operator_id' => $operator->id,
        ];
        if ($periodicityType !== null) {
            $assignmentPayload['periodicity_type'] = $periodicityType;
        }

        $assignmentId = (int) $this->postJson("/api/work-modules/{$workModuleId}/assignments", $assignmentPayload)
            ->assertCreated()
            ->json('data.id');

        Assignment::query()->whereKey($assignmentId)->update([
            'frecuencia' => 3,
            'duration_seconds' => 90,
            'position' => 2,
            'status' => Assignment::STATUS_COMPLETED,
            'started_at' => now()->subHour(),
            'completed_at' => now(),
        ]);

        DB::table('work_modules')->where('id', $workModuleId)->update([
            'operator_id' => $operator->id,
        ]);

        return [
            'user' => $user,
            'company' => $company,
            'operator' => $operator,
            'planningId' => $planningId,
            'workModuleId' => $workModuleId,
            'assignmentId' => $assignmentId,
            'importTask' => $importTask,
            'subTask' => $subTask,
        ];
    }

    public function test_duplicate_week_shifts_range_and_structure_and_resets_execution(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06');

        $response = $this->postJson("/api/plannings/{$ctx['planningId']}/duplicate-week", [])->assertCreated();

        $newId = (int) $response->json('data.id');
        $this->assertNotSame($ctx['planningId'], $newId);

        $newPlanning = Planning::query()->findOrFail($newId);
        $this->assertSame('2026-05-11', $newPlanning->date_from->toDateString());
        $this->assertSame('2026-05-17', $newPlanning->date_to->toDateString());
        $this->assertSame('draft', $newPlanning->status);
        $this->assertStringContainsString('weekly', (string) $newPlanning->name);
        $this->assertSame((int) $ctx['operator']->id, (int) $newPlanning->operator_id);

        $newModule = WorkModule::query()->where('planning_id', $newId)->firstOrFail();
        $this->assertSame('Módulo mañana', $newModule->functional_name);
        $this->assertSame('2026-05-13', $newModule->scheduled_date->toDateString());
        $this->assertSame(WorkModule::DURATION_FOUR_HOURS, $newModule->duration_hours);
        $this->assertSame(0, $newModule->position);
        $this->assertSame((int) $ctx['operator']->id, (int) $newModule->operator_id);

        $newAssignment = Assignment::query()->where('work_module_id', $newModule->id)->firstOrFail();
        $this->assertSame((int) $newModule->id, (int) $newAssignment->work_module_id);
        $this->assertNotSame($ctx['workModuleId'], $newModule->id);
        $this->assertSame('2026-05-13', $newAssignment->scheduled_date->format('Y-m-d'));
        $this->assertSame((int) $ctx['importTask']->id, (int) $newAssignment->task_id);
        $this->assertSame((int) $ctx['subTask']->id, (int) $newAssignment->sub_task_id);
        $this->assertSame(3, $newAssignment->frecuencia);
        $this->assertSame(90, $newAssignment->duration_seconds);
        $this->assertSame(2, $newAssignment->position);
        $this->assertSame(Assignment::STATUS_PENDING, $newAssignment->status);
        $this->assertNull($newAssignment->started_at);
        $this->assertNull($newAssignment->completed_at);
    }

    public function test_duplicate_week_clear_operators_when_copy_operators_false(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06');

        $newId = (int) $this->postJson("/api/plannings/{$ctx['planningId']}/duplicate-week", [
            'copy_operators' => false,
        ])->assertCreated()->json('data.id');

        $p = Planning::query()->findOrFail($newId);
        $this->assertNull($p->operator_id);

        $m = WorkModule::query()->where('planning_id', $newId)->firstOrFail();
        $this->assertNull($m->operator_id);

        $a = Assignment::query()->where('work_module_id', $m->id)->firstOrFail();
        $this->assertNull($a->operator_id);
    }

    public function test_duplicate_week_without_operators_full_returns_readable_payload(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06');

        $newId = (int) $this->postJson("/api/plannings/{$ctx['planningId']}/duplicate-week", [
            'copy_operators' => false,
        ])->assertCreated()->json('data.id');

        $this->assertSame('draft', Planning::query()->findOrFail($newId)->status);

        $full = $this->getJson("/api/plannings/{$newId}/full")->assertOk();

        $full->assertJsonPath('data.schema_version', 6);
        $full->assertJsonPath('data.operator', null);
        $full->assertJsonPath('data.work_modules.0.operator_id', null);
        $full->assertJsonPath('data.work_modules.0.assignments.0.operator_id', null);
        $full->assertJsonPath('data.work_modules.0.assignments.0.sub_task_id', $ctx['subTask']->id);

        $tree = $full->json('data');
        $this->assertGreaterThanOrEqual(1, count($tree['work_modules'][0]['assignments']));
    }

    public function test_planning_full_active_rejects_graph_when_assignment_has_no_operator(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06');

        $this->assertSame('active', Planning::query()->findOrFail($ctx['planningId'])->status);

        Assignment::query()->whereKey($ctx['assignmentId'])->update(['operator_id' => null]);

        $this->getJson("/api/plannings/{$ctx['planningId']}/full")->assertStatus(422);
    }

    public function test_duplicate_week_accepts_custom_range_and_name(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06');

        $newId = (int) $this->postJson("/api/plannings/{$ctx['planningId']}/duplicate-week", [
            'date_from' => '2026-06-01',
            'date_to' => '2026-06-07',
            'name' => 'Semana 20',
        ])->assertCreated()->json('data.id');

        $p = Planning::query()->findOrFail($newId);
        $this->assertSame('Semana 20', $p->name);
        $this->assertSame('2026-06-01', $p->date_from->toDateString());
        $this->assertSame('2026-06-07', $p->date_to->toDateString());

        $m = WorkModule::query()->where('planning_id', $newId)->firstOrFail();
        $this->assertSame('2026-06-03', $m->scheduled_date->toDateString());
    }

    public function test_duplicate_week_legacy_nullable_fields_remain_null_safe(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06');

        DB::table('work_modules')->where('id', $ctx['workModuleId'])->update(['functional_name' => null]);

        Assignment::query()->whereKey($ctx['assignmentId'])->update([
            'frecuencia' => null,
            'duration_seconds' => null,
            'position' => null,
        ]);

        $newId = (int) $this->postJson("/api/plannings/{$ctx['planningId']}/duplicate-week", [])->assertCreated()->json('data.id');

        $m = WorkModule::query()->where('planning_id', $newId)->firstOrFail();
        $this->assertNull($m->functional_name);

        $a = Assignment::query()->where('work_module_id', $m->id)->firstOrFail();
        $this->assertNull($a->frecuencia);
        $this->assertNull($a->duration_seconds);
        $this->assertNull($a->position);
    }

    public function test_weekly_periodicity_assignment_copied_to_next_week(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06', Assignment::PERIODICITY_WEEKLY);

        $this->assertSame(Assignment::PERIODICITY_WEEKLY, Assignment::query()->findOrFail($ctx['assignmentId'])->periodicity_type);

        $newId = (int) $this->postJson("/api/plannings/{$ctx['planningId']}/duplicate-week", [])->assertCreated()->json('data.id');

        $newModule = WorkModule::query()->where('planning_id', $newId)->firstOrFail();
        $newAssignment = Assignment::query()->where('work_module_id', $newModule->id)->firstOrFail();
        $this->assertSame(Assignment::PERIODICITY_WEEKLY, $newAssignment->periodicity_type);
    }

    public function test_null_periodicity_duplicates_like_weekly(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06');

        $this->assertNull(Assignment::query()->findOrFail($ctx['assignmentId'])->periodicity_type);

        $newId = (int) $this->postJson("/api/plannings/{$ctx['planningId']}/duplicate-week", [])->assertCreated()->json('data.id');

        $newModule = WorkModule::query()->where('planning_id', $newId)->firstOrFail();
        $this->assertNotNull(Assignment::query()->where('work_module_id', $newModule->id)->first());
        $this->assertNull(Assignment::query()->where('work_module_id', $newModule->id)->first()->periodicity_type);
    }

    public function test_biweekly_assignment_skipped_on_plus_one_week(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06', Assignment::PERIODICITY_BIWEEKLY);

        $newId = (int) $this->postJson("/api/plannings/{$ctx['planningId']}/duplicate-week", [])->assertCreated()->json('data.id');

        $newModule = WorkModule::query()->where('planning_id', $newId)->firstOrFail();
        $this->assertSame(0, Assignment::query()->where('work_module_id', $newModule->id)->count());
    }

    public function test_biweekly_assignment_copied_when_target_is_two_weeks_later(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06', Assignment::PERIODICITY_BIWEEKLY);

        $newId = (int) $this->postJson("/api/plannings/{$ctx['planningId']}/duplicate-week", [
            'date_from' => '2026-05-18',
            'date_to' => '2026-05-24',
        ])->assertCreated()->json('data.id');

        $newModule = WorkModule::query()->where('planning_id', $newId)->firstOrFail();
        $newAssignment = Assignment::query()->where('work_module_id', $newModule->id)->firstOrFail();
        $this->assertSame('2026-05-20', $newAssignment->scheduled_date->format('Y-m-d'));
        $this->assertSame(Assignment::PERIODICITY_BIWEEKLY, $newAssignment->periodicity_type);
    }

    public function test_monthly_assignment_skipped_when_target_week_has_no_occurrence(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06', Assignment::PERIODICITY_MONTHLY);

        $newId = (int) $this->postJson("/api/plannings/{$ctx['planningId']}/duplicate-week", [])->assertCreated()->json('data.id');

        $newModule = WorkModule::query()->where('planning_id', $newId)->firstOrFail();
        $this->assertSame(0, Assignment::query()->where('work_module_id', $newModule->id)->count());
    }

    public function test_monthly_assignment_copied_when_target_week_contains_monthly_day(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06', Assignment::PERIODICITY_MONTHLY);

        $newId = (int) $this->postJson("/api/plannings/{$ctx['planningId']}/duplicate-week", [
            'date_from' => '2026-06-01',
            'date_to' => '2026-06-07',
        ])->assertCreated()->json('data.id');

        $newModule = WorkModule::query()->where('planning_id', $newId)->firstOrFail();
        $newAssignment = Assignment::query()->where('work_module_id', $newModule->id)->firstOrFail();
        $this->assertSame(Assignment::PERIODICITY_MONTHLY, $newAssignment->periodicity_type);
        $this->assertSame('2026-06-03', $newAssignment->scheduled_date->format('Y-m-d'));
    }

    public function test_planning_full_includes_periodicity_type_per_assignment(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06', Assignment::PERIODICITY_BIWEEKLY);

        $this->getJson("/api/plannings/{$ctx['planningId']}/full")
            ->assertOk()
            ->assertJsonPath('data.schema_version', 6)
            ->assertJsonPath('data.work_modules.0.assignments.0.periodicity_type', Assignment::PERIODICITY_BIWEEKLY);
    }

    public function test_invalid_periodicity_type_rejected_on_manual_assignment(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06');

        $subTaskRepo = new SubTaskRepository;
        $subTaskB = $subTaskRepo->findOrCreateByNameForTask($ctx['importTask'], 'Week subtask B');

        $existingPlanItem = PlanItem::query()->where('sub_task_id', $ctx['subTask']->id)->firstOrFail();

        PlanItem::query()->create([
            'work_plan_id' => (int) $existingPlanItem->work_plan_id,
            'area_id' => (int) $existingPlanItem->area_id,
            'sub_task_id' => $subTaskB->id,
            'measure_value' => null,
            'unit_of_measure_id' => null,
        ]);

        $this->postJson("/api/work-modules/{$ctx['workModuleId']}/assignments", [
            'task_id' => $subTaskB->id,
            'operator_id' => $ctx['operator']->id,
            'periodicity_type' => 'daily',
        ])->assertStatus(422);
    }

    public function test_bulk_assignment_still_duplicated_with_manual_weekly(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06');

        $this->postJson('/api/assignments/bulk', [
            'date_from' => '2026-05-04',
            'date_to' => '2026-05-10',
            'assignments' => [[
                'task_id' => $ctx['importTask']->id,
                'scheduled_date' => '2026-05-06',
                'operator_id' => $ctx['operator']->id,
                'work_module_id' => $ctx['workModuleId'],
            ]],
        ])->assertOk();

        $newId = (int) $this->postJson("/api/plannings/{$ctx['planningId']}/duplicate-week", [])->assertCreated()->json('data.id');

        $newModule = WorkModule::query()->where('planning_id', $newId)->firstOrFail();
        $this->assertSame(2, Assignment::query()->where('work_module_id', $newModule->id)->count());
        $this->assertTrue(Assignment::query()->where('work_module_id', $newModule->id)->where('source', Assignment::SOURCE_BULK)->exists());
    }

    public function test_planning_full_normalizes_null_periodicity_type_to_weekly(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06', Assignment::PERIODICITY_BIWEEKLY);

        Assignment::query()->whereKey($ctx['assignmentId'])->update(['periodicity_type' => null]);

        $this->getJson("/api/plannings/{$ctx['planningId']}/full")
            ->assertOk()
            ->assertJsonPath('data.work_modules.0.assignments.0.periodicity_type', Assignment::PERIODICITY_WEEKLY);
    }

    public function test_planning_full_normalizes_corrupt_periodicity_type_to_weekly(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06');

        Assignment::query()->whereKey($ctx['assignmentId'])->update(['periodicity_type' => 'corrupt_value']);

        $this->getJson("/api/plannings/{$ctx['planningId']}/full")
            ->assertOk()
            ->assertJsonPath('data.work_modules.0.assignments.0.periodicity_type', Assignment::PERIODICITY_WEEKLY);
    }

    public function test_work_modules_planning_listing_compound_index_exists(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $connection = Schema::getConnection();
        $database = $connection->getDatabaseName();
        $rows = $connection->select(
            'SELECT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?',
            [$database, 'work_modules', 'work_modules_planning_deleted_scheduled_position_index']
        );

        $this->assertNotEmpty($rows);
    }

    public function test_manual_duplicate_assignment_returns_domain_validation_not_sql_error(): void
    {
        $ctx = $this->seedPlanningWithModuleAndManualAssignment('2026-05-06');

        $response = $this->postJson("/api/work-modules/{$ctx['workModuleId']}/assignments", [
            'task_id' => $ctx['subTask']->id,
            'operator_id' => $ctx['operator']->id,
        ]);

        $response->assertStatus(422);
        $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
        $this->assertStringNotContainsString('Duplicate entry', $response->getContent());
        $response->assertJsonValidationErrors(['task_id'], 'error.details');
    }
}
