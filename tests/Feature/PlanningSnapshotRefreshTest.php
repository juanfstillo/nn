<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Mongo\PlanningSnapshot;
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
use App\Services\PlanningSnapshotService;
use Database\Seeders\PlannerImportBaselineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class PlanningSnapshotRefreshTest extends TestCase
{
    use RefreshDatabase;

    private function mongoSnapshotAvailable(): bool
    {
        try {
            $connection = PlanningSnapshot::query()->getConnection();

            return method_exists($connection, 'getMongoDB');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return array{planningId: int, workModuleId: int, user: User, operator: Operator}
     */
    private function seedPlanningWithEmptyWorkModule(): array
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $companyRepo = new CompanyRepository;
        $locationRepo = new LocationRepository;
        $areaRepo = new AreaRepository;
        $workPlanRepo = new WorkPlanRepository;

        $company = $companyRepo->findOrCreateByName('Snapshot Refresh Co');
        $location = $locationRepo->findOrCreateForCompany($company, 'Snapshot Loc');
        $areaRepo->findOrCreateForLocation($location, 'Snapshot Area');

        $workPlanType = WorkPlanType::query()->where('slug', 'planner-import')->firstOrFail();
        $workPlanRepo->createWithIngestion(
            $company,
            $workPlanType,
            'Snap plan',
            (string) Str::ulid(),
        );

        $user = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'snap-refresh@example.test',
        ]);

        $operator = Operator::query()->create([
            'company_id' => $company->id,
            'name' => 'Snap Op',
            'email' => 'snap-op@example.test',
            'dni' => 'SNAP-OP',
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $this->actingAs($user, 'sanctum');

        $planningId = (int) $this->postJson('/api/plannings', [
            'name' => 'Semana snapshot',
            'date_from' => '2026-08-01',
            'date_to' => '2026-08-07',
            'status' => 'draft',
        ])->assertCreated()->json('data.id');

        $workModuleId = (int) $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Módulo vacío',
            'scheduled_date' => '2026-08-04',
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated()->json('data.id');

        return [
            'planningId' => $planningId,
            'workModuleId' => $workModuleId,
            'user' => $user,
            'operator' => $operator,
        ];
    }

    public function test_delete_work_module_soft_deletes_full_excludes_module_and_refreshes_mongo_snapshot(): void
    {
        $ctx = $this->seedPlanningWithEmptyWorkModule();
        $planningId = $ctx['planningId'];
        $workModuleId = $ctx['workModuleId'];

        $this->putJson("/api/plannings/{$planningId}", [
            'name' => 'Primed for snapshot',
        ])->assertOk();

        $this->getJson("/api/plannings/{$planningId}/full")
            ->assertOk()
            ->assertJsonCount(1, 'data.work_modules')
            ->assertJsonPath('data.work_modules.0.id', $workModuleId);

        $beforeCreatedAt = null;
        if ($this->mongoSnapshotAvailable()) {
            $before = PlanningSnapshot::query()
                ->where('planning_id', $planningId)
                ->orderByDesc('created_at')
                ->first();
            $this->assertNotNull($before);
            $this->assertCount(1, $before->snapshot['work_modules'] ?? []);
            $beforeCreatedAt = $before->created_at;
        }

        $this->deleteJson("/api/work-modules/{$workModuleId}")->assertNoContent();

        $this->assertSoftDeleted('work_modules', ['id' => $workModuleId]);

        $this->getJson("/api/plannings/{$planningId}/full")
            ->assertOk()
            ->assertJsonCount(0, 'data.work_modules');

        if ($this->mongoSnapshotAvailable()) {
            $after = PlanningSnapshot::query()
                ->where('planning_id', $planningId)
                ->orderByDesc('created_at')
                ->first();
            $this->assertNotNull($after);
            $this->assertNotNull($beforeCreatedAt);
            $this->assertTrue(
                $after->created_at->greaterThanOrEqualTo($beforeCreatedAt),
                'Expected a new snapshot document after delete.',
            );
            $this->assertSame([], $after->snapshot['work_modules'] ?? null);
        }
    }

    public function test_planning_update_refreshes_snapshot_and_full_reflects_dates(): void
    {
        $ctx = $this->seedPlanningWithEmptyWorkModule();
        $planningId = $ctx['planningId'];

        $this->putJson("/api/plannings/{$planningId}", [
            'date_from' => '2026-08-01',
            'date_to' => '2026-08-06',
        ])->assertOk()->assertJsonPath('data.date_to', '2026-08-06');

        $this->getJson("/api/plannings/{$planningId}/full")
            ->assertOk()
            ->assertJsonPath('data.schema_version', PlanningSnapshotMapper::SNAPSHOT_SCHEMA_VERSION)
            ->assertJsonPath('data.date_to', '2026-08-06');

        if ($this->mongoSnapshotAvailable()) {
            $doc = PlanningSnapshot::query()
                ->where('planning_id', $planningId)
                ->orderByDesc('created_at')
                ->first();
            $this->assertNotNull($doc);
            $this->assertSame('2026-08-06', $doc->snapshot['date_to'] ?? null);
        }
    }

    public function test_assign_planning_operator_refreshes_snapshot_and_full_reflects_operator(): void
    {
        $ctx = $this->seedPlanningWithEmptyWorkModule();
        $planningId = $ctx['planningId'];
        $operator = $ctx['operator'];

        $this->postJson("/api/plannings/{$planningId}/assign-operator", [
            'operator_id' => $operator->id,
        ])->assertOk();

        $this->getJson("/api/plannings/{$planningId}/full")
            ->assertOk()
            ->assertJsonPath('data.operator.id', $operator->id);

        if ($this->mongoSnapshotAvailable()) {
            $doc = PlanningSnapshot::query()
                ->where('planning_id', $planningId)
                ->orderByDesc('created_at')
                ->first();
            $this->assertNotNull($doc);
            $this->assertSame($operator->id, $doc->snapshot['operator']['id'] ?? null);
        }
    }

    public function test_work_module_update_refreshes_snapshot_and_full_reflects_functional_name(): void
    {
        $ctx = $this->seedPlanningWithEmptyWorkModule();
        $planningId = $ctx['planningId'];
        $workModuleId = $ctx['workModuleId'];

        $this->putJson("/api/plannings/{$planningId}", ['name' => 'X'])->assertOk();

        $this->patchJson("/api/work-modules/{$workModuleId}", [
            'functional_name' => 'Renombrado API',
        ])->assertOk()->assertJsonPath('data.functional_name', 'Renombrado API');

        $this->getJson("/api/plannings/{$planningId}/full")
            ->assertOk()
            ->assertJsonPath('data.work_modules.0.functional_name', 'Renombrado API');

        if ($this->mongoSnapshotAvailable()) {
            $doc = PlanningSnapshot::query()
                ->where('planning_id', $planningId)
                ->orderByDesc('created_at')
                ->first();
            $this->assertNotNull($doc);
            $modules = $doc->snapshot['work_modules'] ?? [];
            $this->assertSame('Renombrado API', $modules[0]['functional_name'] ?? null);
        }
    }

    public function test_start_assignment_logs_warning_when_snapshot_refresh_fails_without_failing_request(): void
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $companyRepo = new CompanyRepository;
        $locationRepo = new LocationRepository;
        $areaRepo = new AreaRepository;
        $workPlanRepo = new WorkPlanRepository;
        $subTaskRepo = new SubTaskRepository;

        $company = $companyRepo->findOrCreateByName('Log Snap Co');
        $location = $locationRepo->findOrCreateForCompany($company, 'Log Loc');
        $area = $areaRepo->findOrCreateForLocation($location, 'Log Area');

        $workPlanType = WorkPlanType::query()->where('slug', 'planner-import')->firstOrFail();
        $importTask = Task::query()->where('name', 'Tareas importadas')->firstOrFail();
        $workPlan = $workPlanRepo->createWithIngestion(
            $company,
            $workPlanType,
            'Log plan',
            (string) Str::ulid(),
        );
        $sub = $subTaskRepo->findOrCreateByNameForTask($importTask, 'Log sub');
        PlanItem::query()->create([
            'work_plan_id' => $workPlan->id,
            'area_id' => $area->id,
            'sub_task_id' => $sub->id,
            'measure_value' => null,
            'unit_of_measure_id' => null,
        ]);

        $user = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'log-snap@example.test',
        ]);
        $operator = Operator::query()->create([
            'company_id' => $company->id,
            'name' => 'Log Op',
            'email' => 'log-op@example.test',
            'dni' => 'LOG-OP',
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $this->actingAs($user, 'sanctum');

        $planningId = (int) $this->postJson('/api/plannings', [
            'name' => 'Log week',
            'date_from' => '2026-08-10',
            'date_to' => '2026-08-10',
            'status' => 'active',
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/plannings/{$planningId}/assign-operator", [
            'operator_id' => $operator->id,
        ])->assertOk();

        $workModuleId = (int) $this->postJson("/api/plannings/{$planningId}/work-modules", [
            'functional_name' => 'Log mod',
            'scheduled_date' => '2026-08-10',
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
        ])->assertCreated()->json('data.id');

        $assignmentId = (int) $this->postJson("/api/work-modules/{$workModuleId}/assignments", [
            'task_id' => $sub->id,
            'operator_id' => $operator->id,
        ])->assertCreated()->json('data.id');

        $mock = Mockery::mock(PlanningSnapshotService::class);
        $mock->shouldReceive('saveSnapshotIfWorkModuleLinked')
            ->once()
            ->andThrow(new \RuntimeException('forced snapshot failure'));
        $this->instance(PlanningSnapshotService::class, $mock);

        Event::fake();

        $this->postJson("/api/assignments/{$assignmentId}/start")
            ->assertOk()
            ->assertJsonPath('data.status', 'in_progress');

        Event::assertDispatched(MessageLogged::class, function (MessageLogged $event) use ($assignmentId): bool {
            return $event->level === 'warning'
                && str_contains($event->message, 'Planning snapshot refresh failed after assignment state change')
                && (int) ($event->context['assignment_id'] ?? 0) === $assignmentId
                && isset($event->context['exception'], $event->context['message']);
        });
    }
}
