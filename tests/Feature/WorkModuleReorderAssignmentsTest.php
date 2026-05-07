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
use App\Services\PlanningSnapshotMapper;
use Database\Seeders\PlannerImportBaselineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class WorkModuleReorderAssignmentsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{
     *     planningId: int,
     *     workModuleId: int,
     *     assignmentIds: list<int>,
     *     user: User,
     *     operator: Operator
     * }
     */
    private function seedPlanningWithThreeAssignments(): array
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $companyRepo = new CompanyRepository;
        $locationRepo = new LocationRepository;
        $areaRepo = new AreaRepository;
        $workPlanRepo = new WorkPlanRepository;
        $subTaskRepo = new SubTaskRepository;

        $company = $companyRepo->findOrCreateByName('Reorder Co');
        $location = $locationRepo->findOrCreateForCompany($company, 'Reorder Loc');
        $area = $areaRepo->findOrCreateForLocation($location, 'Reorder Area');

        $workPlanType = WorkPlanType::query()->where('slug', 'planner-import')->firstOrFail();
        $importTask = Task::query()->where('name', 'Tareas importadas')->firstOrFail();

        $workPlan = $workPlanRepo->createWithIngestion(
            $company,
            $workPlanType,
            'Reorder plan',
            (string) Str::ulid(),
        );

        $subA = $subTaskRepo->findOrCreateByNameForTask($importTask, 'Reorder sub A');
        $subB = $subTaskRepo->findOrCreateByNameForTask($importTask, 'Reorder sub B');
        $subC = $subTaskRepo->findOrCreateByNameForTask($importTask, 'Reorder sub C');

        foreach ([$subA, $subB, $subC] as $sub) {
            PlanItem::query()->create([
                'work_plan_id' => $workPlan->id,
                'area_id' => $area->id,
                'sub_task_id' => $sub->id,
                'measure_value' => null,
                'unit_of_measure_id' => null,
            ]);
        }

        $user = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'reorder@example.test',
        ]);

        $operator = Operator::query()->create([
            'company_id' => $company->id,
            'name' => 'Reorder Op',
            'email' => 'reorder-op@example.test',
            'dni' => 'REORDER-OP',
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $this->actingAs($user, 'sanctum');

        $planningId = (int) $this->postJson('/api/plannings', [
            'name' => 'Semana reorder',
            'date_from' => '2026-07-06',
            'date_to' => '2026-07-12',
            'status' => 'active',
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/plannings/{$planningId}/assign-operator", [
            'operator_id' => $operator->id,
        ])->assertOk();

        $workModuleId = (int) $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Módulo reorder',
            'scheduled_date' => '2026-07-08',
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated()->json('data.id');

        $ids = [];
        foreach ([$subA, $subB, $subC] as $sub) {
            $ids[] = (int) $this->postJson("/api/work-modules/{$workModuleId}/assignments", [
                'task_id' => $sub->id,
                'operator_id' => $operator->id,
            ])->assertCreated()->json('data.id');
        }

        return [
            'planningId' => $planningId,
            'workModuleId' => $workModuleId,
            'assignmentIds' => $ids,
            'user' => $user,
            'operator' => $operator,
        ];
    }

    public function test_reorder_success_and_full_reflects_positions(): void
    {
        $ctx = $this->seedPlanningWithThreeAssignments();
        [$id0, $id1, $id2] = $ctx['assignmentIds'];

        $reversed = [$id2, $id0, $id1];

        $this->patchJson("/api/work-modules/{$ctx['workModuleId']}/reorder", [
            'ordered_assignment_ids' => $reversed,
        ])
            ->assertOk()
            ->assertJsonPath('data.success', true)
            ->assertJsonPath('data.ordered_assignment_ids', $reversed);

        $rows = Assignment::query()->whereIn('id', $ctx['assignmentIds'])->orderBy('id')->get()->keyBy('id');
        $this->assertSame(0, (int) $rows[$id2]->position);
        $this->assertSame(1, (int) $rows[$id0]->position);
        $this->assertSame(2, (int) $rows[$id1]->position);

        $full = $this->getJson("/api/plannings/{$ctx['planningId']}/full")->assertOk();
        $full->assertJsonPath('data.schema_version', PlanningSnapshotMapper::SNAPSHOT_SCHEMA_VERSION);
        $idsInFull = array_map(
            static fn (array $a) => (int) $a['id'],
            $full->json('data.work_modules.0.assignments'),
        );
        $this->assertSame($reversed, $idsInFull);
        $positions = array_column($full->json('data.work_modules.0.assignments'), 'position');
        $this->assertSame([0, 1, 2], $positions);
    }

    public function test_reorder_rejects_duplicate_ids_in_payload(): void
    {
        $ctx = $this->seedPlanningWithThreeAssignments();
        [$id0, $id1, $id2] = $ctx['assignmentIds'];

        $this->patchJson("/api/work-modules/{$ctx['workModuleId']}/reorder", [
            'ordered_assignment_ids' => [$id0, $id1, $id1],
        ])->assertStatus(422);
    }

    public function test_reorder_rejects_assignment_from_other_module(): void
    {
        $ctx = $this->seedPlanningWithThreeAssignments();
        [$id0, $id1, $id2] = $ctx['assignmentIds'];

        $otherModuleId = (int) $this->postJson("/api/plannings/{$ctx['planningId']}/work-modules", [
            'functional_name' => 'Otro módulo',
            'scheduled_date' => '2026-07-09',
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated()->json('data.id');

        $importTask = Task::query()->where('name', 'Tareas importadas')->firstOrFail();
        $subOther = (new SubTaskRepository)->findOrCreateByNameForTask($importTask, 'Reorder other sub');
        $refPlanItem = PlanItem::query()->where('sub_task_id', Assignment::query()->findOrFail($id0)->sub_task_id)->firstOrFail();
        PlanItem::query()->create([
            'work_plan_id' => (int) $refPlanItem->work_plan_id,
            'area_id' => (int) $refPlanItem->area_id,
            'sub_task_id' => $subOther->id,
            'measure_value' => null,
            'unit_of_measure_id' => null,
        ]);

        $otherAssignmentId = (int) $this->postJson("/api/work-modules/{$otherModuleId}/assignments", [
            'task_id' => $subOther->id,
            'operator_id' => $ctx['operator']->id,
        ])->assertCreated()->json('data.id');

        $this->patchJson("/api/work-modules/{$ctx['workModuleId']}/reorder", [
            'ordered_assignment_ids' => [$id0, $id1, $otherAssignmentId],
        ])->assertStatus(422);
    }

    public function test_full_orders_null_positions_last_then_by_id(): void
    {
        $ctx = $this->seedPlanningWithThreeAssignments();
        [$id0, $id1, $id2] = $ctx['assignmentIds'];

        Assignment::query()->whereKey($id0)->update(['position' => 1]);
        Assignment::query()->whereKey($id1)->update(['position' => null]);
        Assignment::query()->whereKey($id2)->update(['position' => 0]);

        $full = $this->getJson("/api/plannings/{$ctx['planningId']}/full")->assertOk();
        $idsInFull = array_map(
            static fn (array $a) => (int) $a['id'],
            $full->json('data.work_modules.0.assignments'),
        );
        $this->assertSame([$id2, $id0, $id1], $idsInFull);
    }

    public function test_reorder_invalid_payload_does_not_change_positions(): void
    {
        $ctx = $this->seedPlanningWithThreeAssignments();
        [$id0, $id1, $id2] = $ctx['assignmentIds'];

        Assignment::query()->whereKey($id0)->update(['position' => 0]);
        Assignment::query()->whereKey($id1)->update(['position' => 1]);
        Assignment::query()->whereKey($id2)->update(['position' => 2]);

        $before = Assignment::query()->whereIn('id', $ctx['assignmentIds'])->pluck('position', 'id')->all();

        $this->patchJson("/api/work-modules/{$ctx['workModuleId']}/reorder", [
            'ordered_assignment_ids' => [$id0, $id1],
        ])->assertStatus(422);

        $after = Assignment::query()->whereIn('id', $ctx['assignmentIds'])->pluck('position', 'id')->all();
        $this->assertSame($before, $after);
    }
}
