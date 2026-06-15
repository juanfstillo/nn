<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Operator;
use App\Models\Role;
use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_selects_company_for_multi_membership_user(): void
    {
        $companyA = Company::query()->create(['name' => 'Ctx Tenant A']);
        $companyB = Company::query()->create(['name' => 'Ctx Tenant B']);

        $user = User::factory()->create(['company_id' => null]);
        $this->addMembership($user, $companyA, RoleCatalog::OWNER);
        $this->addMembership($user, $companyB, RoleCatalog::OWNER);

        $this->makeOperator($companyA, 'Operator A', 'ctx-op-a@example.test');
        $this->makeOperator($companyB, 'Operator B', 'ctx-op-b@example.test');

        $this->actingAs($user, 'sanctum');

        $response = $this->withHeader('X-Company-Id', (string) $companyB->id)
            ->getJson('/api/operators');

        $response->assertOk();
        $this->assertCount(1, $response->json('data'));
        $this->assertSame('Operator B', $response->json('data.0.name'));
    }

    public function test_header_for_company_without_membership_returns_403(): void
    {
        $companyA = Company::query()->create(['name' => 'Ctx Member Co']);
        $companyB = Company::query()->create(['name' => 'Ctx Foreign Co']);

        $user = User::factory()->create(['company_id' => null]);
        $this->addMembership($user, $companyA, RoleCatalog::OWNER);

        $this->actingAs($user, 'sanctum');

        $this->withHeader('X-Company-Id', (string) $companyB->id)
            ->getJson('/api/operators')
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'COMPANY_FORBIDDEN');
    }

    public function test_multi_membership_without_header_or_default_returns_400(): void
    {
        $companyA = Company::query()->create(['name' => 'Ctx Multi A']);
        $companyB = Company::query()->create(['name' => 'Ctx Multi B']);

        $user = User::factory()->create(['company_id' => null]);
        $this->addMembership($user, $companyA, RoleCatalog::OWNER);
        $this->addMembership($user, $companyB, RoleCatalog::OWNER);

        $this->actingAs($user, 'sanctum');

        $this->getJson('/api/operators')
            ->assertStatus(400)
            ->assertJsonPath('error.code', 'COMPANY_HEADER_REQUIRED');
    }

    public function test_expired_license_returns_403(): void
    {
        $company = Company::query()->create([
            'name' => 'Ctx Expired Co',
            'license_expires_at' => now()->subDay()->toDateString(),
        ]);

        $user = User::factory()->create(['company_id' => null]);
        $this->addMembership($user, $company, RoleCatalog::OWNER);

        $this->actingAs($user, 'sanctum');

        $this->getJson('/api/operators')
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'LICENSE_INACTIVE');
    }

    public function test_suspended_company_returns_403(): void
    {
        $company = Company::query()->create([
            'name' => 'Ctx Suspended Co',
            'status' => 'suspended',
        ]);

        $user = User::factory()->create(['company_id' => null]);
        $this->addMembership($user, $company, RoleCatalog::OWNER);

        $this->actingAs($user, 'sanctum');

        $this->getJson('/api/operators')
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'LICENSE_INACTIVE');
    }

    /**
     * Un user legacy (con company_id pero SIN membership/rol) resuelve el
     * contexto pero no tiene permisos: los endpoints con guard de rol le dan
     * 403 FORBIDDEN_ROLE. (Se borran las memberships que agrega la factory para
     * simular el caso legacy real.)
     */
    public function test_legacy_user_without_roles_is_forbidden_on_guarded_endpoints(): void
    {
        $company = Company::query()->create(['name' => 'Ctx Legacy Co']);
        $user = User::factory()->create(['company_id' => $company->id]);
        $user->memberships()->delete();

        $this->actingAs($user, 'sanctum');

        $this->getJson('/api/operators')
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN_ROLE');
    }

    public function test_me_returns_memberships(): void
    {
        $company = Company::query()->create(['name' => 'Ctx Me Co']);

        $user = User::factory()->create(['company_id' => null]);
        $this->addMembership($user, $company, RoleCatalog::OPERARIO);

        $this->actingAs($user, 'sanctum');

        $response = $this->getJson('/api/me');

        $response->assertOk();
        $this->assertCount(1, $response->json('data.memberships'));
        $this->assertSame($company->id, $response->json('data.memberships.0.company_id'));
        $this->assertSame(RoleCatalog::OPERARIO, $response->json('data.memberships.0.role_slug'));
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

    private function makeOperator(Company $company, string $name, string $email): Operator
    {
        return Operator::query()->create([
            'company_id' => $company->id,
            'name' => $name,
            'email' => $email,
            'dni' => 'CTX-'.$company->id,
            'phone' => null,
            'status' => Operator::STATUS_ACTIVE,
        ]);
    }
}
