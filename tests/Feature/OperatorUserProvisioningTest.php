<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperatorUserProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_operator_provisions_invited_user_and_membership(): void
    {
        $company = Company::query()->create(['name' => 'Prov Co']);
        $admin = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($admin, 'sanctum');

        $response = $this->postJson('/api/operators', [
            'name' => 'Juana Operaria',
            'email' => 'juana-prov@example.test',
            'dni' => 'PROV-1',
        ]);

        $response->assertCreated();

        $user = User::query()->where('email', 'juana-prov@example.test')->firstOrFail();

        $this->assertNull($user->password);
        $this->assertNull($user->activated_at);
        $this->assertSame($user->id, $response->json('data.user_id'));

        $operarioRole = Role::query()->where('slug', RoleCatalog::OPERARIO)->firstOrFail();
        $this->assertDatabaseHas('company_memberships', [
            'user_id' => $user->id,
            'role_id' => $operarioRole->id,
            'company_id' => $company->id,
            'deleted_at' => null,
        ]);
    }

    public function test_same_email_in_second_company_reuses_user(): void
    {
        $companyA = Company::query()->create(['name' => 'Prov Multi A']);
        $companyB = Company::query()->create(['name' => 'Prov Multi B']);

        $adminA = User::factory()->create(['company_id' => $companyA->id]);
        $adminB = User::factory()->create(['company_id' => $companyB->id]);

        $payload = [
            'name' => 'Pedro Compartido',
            'email' => 'pedro-prov@example.test',
            'dni' => 'PROV-2',
        ];

        $this->actingAs($adminA, 'sanctum');
        $firstUserId = $this->postJson('/api/operators', $payload)
            ->assertCreated()
            ->json('data.user_id');

        $this->actingAs($adminB, 'sanctum');
        $secondUserId = $this->postJson('/api/operators', $payload)
            ->assertCreated()
            ->json('data.user_id');

        $this->assertSame($firstUserId, $secondUserId);

        $memberships = CompanyMembership::query()
            ->where('user_id', $firstUserId)
            ->get();

        $this->assertCount(2, $memberships);
        $this->assertEqualsCanonicalizing(
            [$companyA->id, $companyB->id],
            $memberships->pluck('company_id')->all(),
        );
    }
}
