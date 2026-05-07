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
use App\Support\AssignmentTetrisColor;
use Database\Seeders\PlannerImportBaselineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AssignmentColorHexTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{
     *     user: User,
     *     operator: Operator,
     *     planningId: int,
     *     workModuleId: int,
     *     assignmentId: int,
     *     importTask: Task,
     *     subTask: \App\Models\SubTask
     * }
     */
    private function seedPlanningModuleAndAssignment(array $assignmentPayload = []): array
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $companyRepo = new CompanyRepository;
        $locationRepo = new LocationRepository;
        $areaRepo = new AreaRepository;
        $workPlanRepo = new WorkPlanRepository;
        $subTaskRepo = new SubTaskRepository;

        $company = $companyRepo->findOrCreateByName('Color Hex Co');
        $location = $locationRepo->findOrCreateForCompany($company, 'Color Loc');
        $area = $areaRepo->findOrCreateForLocation($location, 'Color Area');

        $workPlanType = WorkPlanType::query()->where('slug', 'planner-import')->firstOrFail();
        $importTask = Task::query()->where('name', 'Tareas importadas')->firstOrFail();

        $workPlan = $workPlanRepo->createWithIngestion(
            $company,
            $workPlanType,
            'Color plan',
            (string) Str::ulid(),
        );

        $subTask = $subTaskRepo->findOrCreateByNameForTask($importTask, 'Color subtask');

        PlanItem::query()->create([
            'work_plan_id' => $workPlan->id,
            'area_id' => $area->id,
            'sub_task_id' => $subTask->id,
            'measure_value' => null,
            'unit_of_measure_id' => null,
        ]);

        $user = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'color-hex@example.test',
        ]);

        $operator = Operator::query()->create([
            'company_id' => $company->id,
            'name' => 'Color Op',
            'email' => 'color-op@example.test',
            'dni' => 'COLOR-OP',
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $this->actingAs($user, 'sanctum');

        $planningId = (int) $this->postJson('/api/plannings', [
            'name' => 'Semana color',
            'date_from' => '2026-05-04',
            'date_to' => '2026-05-10',
            'status' => 'active',
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/plannings/{$planningId}/assign-operator", [
            'operator_id' => $operator->id,
        ])->assertOk();

        $workModuleId = (int) $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Módulo color',
            'scheduled_date' => '2026-05-06',
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated()->json('data.id');

        $payload = array_merge([
            'task_id' => $subTask->id,
            'operator_id' => $operator->id,
        ], $assignmentPayload);

        $assignmentId = (int) $this->postJson("/api/work-modules/{$workModuleId}/assignments", $payload)
            ->assertCreated()
            ->json('data.id');

        DB::table('work_modules')->where('id', $workModuleId)->update([
            'operator_id' => $operator->id,
        ]);

        return [
            'user' => $user,
            'operator' => $operator,
            'planningId' => $planningId,
            'workModuleId' => $workModuleId,
            'assignmentId' => $assignmentId,
            'importTask' => $importTask,
            'subTask' => $subTask,
        ];
    }

    public function test_manual_assignment_persists_provided_color_hex(): void
    {
        $ctx = $this->seedPlanningModuleAndAssignment([
            'color_hex' => '#4a90e2',
        ]);

        $row = Assignment::query()->findOrFail($ctx['assignmentId']);
        $this->assertSame('#4A90E2', $row->color_hex);
    }

    public function test_manual_create_response_includes_normalized_color(): void
    {
        $ctx = $this->seedPlanningModuleAndAssignment([]);

        $subTaskB = (new SubTaskRepository)->findOrCreateByNameForTask($ctx['importTask'], 'Color subtask C');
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
            'color_hex' => '#abCd12',
        ])
            ->assertCreated()
            ->assertJsonPath('data.color', '#ABCD12')
            ->assertJsonPath('data.color_hex', '#ABCD12');
    }

    public function test_invalid_color_hex_rejected(): void
    {
        $ctx = $this->seedPlanningModuleAndAssignment([]);

        $subTaskB = (new SubTaskRepository)->findOrCreateByNameForTask($ctx['importTask'], 'Color subtask B');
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
            'color_hex' => '#GGGGGG',
        ])->assertStatus(422);
    }

    public function test_manual_assignment_without_color_gets_deterministic_stored_hex(): void
    {
        $ctx = $this->seedPlanningModuleAndAssignment([]);

        $expected = AssignmentTetrisColor::deterministicFallbackHex((int) $ctx['subTask']->id, (int) $ctx['importTask']->id);
        $row = Assignment::query()->findOrFail($ctx['assignmentId']);
        $this->assertSame($expected, $row->color_hex);
    }

    public function test_full_returns_color_for_new_assignment(): void
    {
        $ctx = $this->seedPlanningModuleAndAssignment([
            'color_hex' => '#112233',
        ]);

        $this->getJson("/api/plannings/{$ctx['planningId']}/full")
            ->assertOk()
            ->assertJsonPath('data.schema_version', 6)
            ->assertJsonPath('data.work_modules.0.assignments.0.color', '#112233');
    }

    public function test_full_returns_fallback_color_when_color_hex_null(): void
    {
        $ctx = $this->seedPlanningModuleAndAssignment([]);

        Assignment::query()->whereKey($ctx['assignmentId'])->update(['color_hex' => null]);

        $expected = AssignmentTetrisColor::displayHex(
            null,
            (int) $ctx['subTask']->id,
            (int) $ctx['importTask']->id,
        );

        $this->getJson("/api/plannings/{$ctx['planningId']}/full")
            ->assertOk()
            ->assertJsonPath('data.work_modules.0.assignments.0.color', $expected);
    }

    public function test_duplicate_week_copies_color_hex(): void
    {
        $ctx = $this->seedPlanningModuleAndAssignment([
            'color_hex' => '#ABCDEF',
        ]);

        $newId = (int) $this->postJson("/api/plannings/{$ctx['planningId']}/duplicate-week", [])
            ->assertCreated()
            ->json('data.id');

        $newModule = WorkModule::query()->where('planning_id', $newId)->firstOrFail();
        $copy = Assignment::query()->where('work_module_id', $newModule->id)->firstOrFail();
        $this->assertSame('#ABCDEF', $copy->color_hex);
    }

    public function test_generic_duplicate_copies_color_hex(): void
    {
        $ctx = $this->seedPlanningModuleAndAssignment([
            'color_hex' => '#FEDCBA',
        ]);

        $newId = (int) $this->postJson("/api/plannings/{$ctx['planningId']}/duplicate", [
            'date_from' => '2026-05-11',
            'date_to' => '2026-05-17',
        ])->assertCreated()->json('data.id');

        $newModule = WorkModule::query()->where('planning_id', $newId)->firstOrFail();
        $copy = Assignment::query()->where('work_module_id', $newModule->id)->firstOrFail();
        $this->assertSame('#FEDCBA', $copy->color_hex);
    }

    public function test_bulk_and_manual_remain_safe_with_colors_in_full(): void
    {
        $ctx = $this->seedPlanningModuleAndAssignment([
            'color_hex' => '#010101',
        ]);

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

        $bulk = Assignment::query()
            ->where('work_module_id', $ctx['workModuleId'])
            ->where('source', Assignment::SOURCE_BULK)
            ->firstOrFail();
        $this->assertNull($bulk->color_hex);

        $resp = $this->getJson("/api/plannings/{$ctx['planningId']}/full")->assertOk();
        $colors = collect($resp->json('data.work_modules.0.assignments'))->pluck('color')->all();
        $this->assertCount(2, $colors);
        $this->assertContains('#010101', $colors);

        $bulkColor = AssignmentTetrisColor::displayHex(null, null, (int) $ctx['importTask']->id);
        $this->assertContains($bulkColor, $colors);
    }
}
