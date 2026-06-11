<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Operator;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Support\RoleCatalog;
use Database\Seeders\PlannerImportBaselineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MyAssignmentsScopeTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2026-06-15';

    public function test_operario_sees_only_own_assignments(): void
    {
        [$user, , $otherAssignment, $ownAssignment] = $this->makeFixture();

        $this->actingAs($user, 'sanctum');

        $response = $this->getJson('/api/me/assignments?date='.self::DATE);

        $response->assertOk();
        $this->assertSame(1, $response->json('meta.total'));
        $this->assertSame($ownAssignment->id, $response->json('data.0.id'));
        $this->assertNotSame($otherAssignment->id, $response->json('data.0.id'));
    }

    public function test_operario_cannot_request_another_operators_assignments(): void
    {
        [$user, $otherOperator] = $this->makeFixture();

        $this->actingAs($user, 'sanctum');

        $this->getJson('/api/me/assignments?date='.self::DATE.'&operator_id='.$otherOperator->id)
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'OPERATOR_SCOPE_FORBIDDEN');
    }

    public function test_operario_cannot_start_anothers_assignment(): void
    {
        [$user, , $otherAssignment] = $this->makeFixture();

        $this->actingAs($user, 'sanctum');

        $this->postJson("/api/assignments/{$otherAssignment->id}/start")
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'OPERATOR_SCOPE_FORBIDDEN');
    }

    public function test_operario_can_start_and_complete_own_assignment(): void
    {
        [$user, , , $ownAssignment] = $this->makeFixture();

        $this->actingAs($user, 'sanctum');

        $this->postJson("/api/assignments/{$ownAssignment->id}/start")
            ->assertOk()
            ->assertJsonPath('data.status', Assignment::STATUS_IN_PROGRESS);

        $this->postJson("/api/assignments/{$ownAssignment->id}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', Assignment::STATUS_COMPLETED);
    }

    public function test_owner_sees_all_assignments_without_filter(): void
    {
        [, , , , $company] = $this->makeFixture();

        $owner = User::factory()->create(['company_id' => null]);
        $this->addMembership($owner, $company, RoleCatalog::OWNER);

        $this->actingAs($owner, 'sanctum');

        $response = $this->getJson('/api/me/assignments?date='.self::DATE);

        $response->assertOk();
        $this->assertSame(2, $response->json('meta.total'));
    }

    /**
     * Company with two operators (one linked to the acting operario user) and
     * one pending assignment each.
     *
     * @return array{0: User, 1: Operator, 2: Assignment, 3: Assignment, 4: Company}
     */
    private function makeFixture(): array
    {
        $this->seed(PlannerImportBaselineSeeder::class);

        $company = Company::query()->create(['name' => 'Scope Co']);
        $importTask = Task::query()->where('name', 'Tareas importadas')->firstOrFail();

        $user = User::factory()->create(['company_id' => null]);
        $this->addMembership($user, $company, RoleCatalog::OPERARIO);

        $ownOperator = Operator::query()->create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'name' => 'Operario Propio',
            'email' => 'scope-own@example.test',
            'dni' => 'SCOPE-1',
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $otherOperator = Operator::query()->create([
            'company_id' => $company->id,
            'name' => 'Operario Ajeno',
            'email' => 'scope-other@example.test',
            'dni' => 'SCOPE-2',
            'status' => Operator::STATUS_ACTIVE,
        ]);

        $ownAssignment = $this->makeAssignment($company, $importTask, $ownOperator);
        $otherAssignment = $this->makeAssignment($company, $importTask, $otherOperator);

        return [$user, $otherOperator, $otherAssignment, $ownAssignment, $company];
    }

    private function makeAssignment(Company $company, Task $task, Operator $operator): Assignment
    {
        return Assignment::query()->create([
            'company_id' => $company->id,
            'work_module_id' => null,
            'task_id' => $task->id,
            'source' => Assignment::SOURCE_BULK,
            'operator_id' => $operator->id,
            'scheduled_date' => self::DATE,
            'status' => Assignment::STATUS_PENDING,
        ]);
    }

    private function addMembership(User $user, Company $company, string $roleSlug): CompanyMembership
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();

        return CompanyMembership::query()->create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'company_id' => $company->id,
        ]);
    }
}
