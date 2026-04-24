<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Company;
use App\Models\Operator;
use App\Models\Task;
use App\Models\TaskGroup;
use App\Models\User;
use App\Models\WorkModule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanningMetricsTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoint_returns_basic_metrics_and_completion_rate(): void
    {
        [$company, $user, $operator, $tasks] = $this->metricsFixtures();

        Assignment::query()->create([
            'company_id' => $company->id,
            'work_module_id' => null,
            'task_id' => $tasks[0]->id,
            'source' => Assignment::SOURCE_BULK,
            'operator_id' => $operator->id,
            'scheduled_date' => '2026-01-10',
            'status' => Assignment::STATUS_COMPLETED,
        ]);
        Assignment::query()->create([
            'company_id' => $company->id,
            'work_module_id' => null,
            'task_id' => $tasks[1]->id,
            'source' => Assignment::SOURCE_BULK,
            'operator_id' => $operator->id,
            'scheduled_date' => '2026-01-10',
            'status' => Assignment::STATUS_COMPLETED,
        ]);
        Assignment::query()->create([
            'company_id' => $company->id,
            'work_module_id' => null,
            'task_id' => $tasks[2]->id,
            'source' => Assignment::SOURCE_BULK,
            'operator_id' => $operator->id,
            'scheduled_date' => '2026-01-10',
            'status' => Assignment::STATUS_PENDING,
        ]);

        WorkModule::query()->create([
            'company_id' => $company->id,
            'planning_id' => null,
            'scheduled_date' => '2026-01-10',
            'duration_hours' => WorkModule::DURATION_FOUR_HOURS,
            'operator_id' => $operator->id,
            'position' => 0,
        ]);

        $this->actingAs($user, 'sanctum');

        $response = $this->getJson('/api/metrics/planning?date_from=2026-01-10&date_to=2026-01-10');

        $response->assertOk()
            ->assertJsonPath('data.total_assignments', 3)
            ->assertJsonPath('data.completed_assignments', 2)
            ->assertJsonPath('data.assigned_modules', 1)
            ->assertJsonPath('data.unassigned_modules', 0);

        $rate = (float) $response->json('data.completion_rate');
        $this->assertEqualsWithDelta(2 / 3, $rate, 0.00001);
    }

    public function test_completion_rate_is_zero_when_no_assignments_in_range(): void
    {
        [$company, $user, $operator, $tasks] = $this->metricsFixtures();

        Assignment::query()->create([
            'company_id' => $company->id,
            'work_module_id' => null,
            'task_id' => $tasks[0]->id,
            'source' => Assignment::SOURCE_BULK,
            'operator_id' => $operator->id,
            'scheduled_date' => '2026-02-01',
            'status' => Assignment::STATUS_COMPLETED,
        ]);

        $this->actingAs($user, 'sanctum');

        $response = $this->getJson('/api/metrics/planning?date_from=2026-01-10&date_to=2026-01-10');

        $response->assertOk()
            ->assertJsonPath('data.total_assignments', 0)
            ->assertJsonPath('data.completed_assignments', 0);

        $this->assertEqualsWithDelta(0.0, (float) $response->json('data.completion_rate'), 0.00001);
    }

    public function test_only_assignments_inside_date_range_are_counted(): void
    {
        [$company, $user, $operator, $tasks] = $this->metricsFixtures();

        Assignment::query()->create([
            'company_id' => $company->id,
            'work_module_id' => null,
            'task_id' => $tasks[0]->id,
            'source' => Assignment::SOURCE_BULK,
            'operator_id' => $operator->id,
            'scheduled_date' => '2026-01-05',
            'status' => Assignment::STATUS_COMPLETED,
        ]);
        Assignment::query()->create([
            'company_id' => $company->id,
            'work_module_id' => null,
            'task_id' => $tasks[1]->id,
            'source' => Assignment::SOURCE_BULK,
            'operator_id' => $operator->id,
            'scheduled_date' => '2026-01-15',
            'status' => Assignment::STATUS_COMPLETED,
        ]);
        Assignment::query()->create([
            'company_id' => $company->id,
            'work_module_id' => null,
            'task_id' => $tasks[2]->id,
            'source' => Assignment::SOURCE_BULK,
            'operator_id' => $operator->id,
            'scheduled_date' => '2026-01-25',
            'status' => Assignment::STATUS_COMPLETED,
        ]);

        $this->actingAs($user, 'sanctum');

        $response = $this->getJson('/api/metrics/planning?date_from=2026-01-10&date_to=2026-01-20');

        $response->assertOk()
            ->assertJsonPath('data.total_assignments', 1)
            ->assertJsonPath('data.completed_assignments', 1)
            ->assertJsonPath('data.completion_rate', 1.0);
    }

    public function test_metrics_do_not_mix_other_company_data(): void
    {
        [$companyA, $userA, $operatorA, $tasksA] = $this->metricsFixtures('Metrics Co A');

        $companyB = Company::query()->create(['name' => 'Metrics Co B']);
        $operatorB = Operator::query()->create([
            'company_id' => $companyB->id,
            'name' => 'Op B',
            'email' => 'op-b-metrics@example.test',
            'dni' => 'MET-B',
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);
        $groupB = TaskGroup::query()->create(['name' => 'Group B', 'description' => null]);
        $taskB1 = Task::query()->create([
            'task_group_id' => $groupB->id,
            'name' => 'Task B1',
            'abbreviation' => 'B1',
            'description' => null,
        ]);
        $taskB2 = Task::query()->create([
            'task_group_id' => $groupB->id,
            'name' => 'Task B2',
            'abbreviation' => 'B2',
            'description' => null,
        ]);

        Assignment::query()->create([
            'company_id' => $companyA->id,
            'work_module_id' => null,
            'task_id' => $tasksA[0]->id,
            'source' => Assignment::SOURCE_BULK,
            'operator_id' => $operatorA->id,
            'scheduled_date' => '2026-03-10',
            'status' => Assignment::STATUS_COMPLETED,
        ]);
        Assignment::query()->create([
            'company_id' => $companyA->id,
            'work_module_id' => null,
            'task_id' => $tasksA[1]->id,
            'source' => Assignment::SOURCE_BULK,
            'operator_id' => $operatorA->id,
            'scheduled_date' => '2026-03-10',
            'status' => Assignment::STATUS_COMPLETED,
        ]);

        Assignment::query()->create([
            'company_id' => $companyB->id,
            'work_module_id' => null,
            'task_id' => $taskB1->id,
            'source' => Assignment::SOURCE_BULK,
            'operator_id' => $operatorB->id,
            'scheduled_date' => '2026-03-10',
            'status' => Assignment::STATUS_COMPLETED,
        ]);
        Assignment::query()->create([
            'company_id' => $companyB->id,
            'work_module_id' => null,
            'task_id' => $taskB2->id,
            'source' => Assignment::SOURCE_BULK,
            'operator_id' => $operatorB->id,
            'scheduled_date' => '2026-03-10',
            'status' => Assignment::STATUS_COMPLETED,
        ]);

        $this->actingAs($userA, 'sanctum');

        $response = $this->getJson('/api/metrics/planning?date_from=2026-03-10&date_to=2026-03-10');

        $response->assertOk()
            ->assertJsonPath('data.total_assignments', 2)
            ->assertJsonPath('data.completed_assignments', 2)
            ->assertJsonPath('data.completion_rate', 1.0);
    }

    /**
     * @return array{0: Company, 1: User, 2: Operator, 3: array<int, Task>}
     */
    private function metricsFixtures(string $companyName = 'Metrics Co'): array
    {
        $company = Company::query()->create(['name' => $companyName]);
        $user = User::factory()->create([
            'company_id' => $company->id,
            'email' => 'metrics-user-'.$company->id.'@example.test',
        ]);
        $operator = Operator::query()->create([
            'company_id' => $company->id,
            'name' => 'Metrics Op',
            'email' => 'metrics-op-'.$company->id.'@example.test',
            'dni' => 'MET-'.$company->id,
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $group = TaskGroup::query()->create(['name' => 'Metrics group '.$company->id, 'description' => null]);
        $tasks = [];
        foreach (['T1', 'T2', 'T3'] as $label) {
            $tasks[] = Task::query()->create([
                'task_group_id' => $group->id,
                'name' => $label.' '.$company->id,
                'abbreviation' => $label,
                'description' => null,
            ]);
        }

        return [$company, $user, $operator, $tasks];
    }
}
