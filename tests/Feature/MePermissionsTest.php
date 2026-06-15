<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\Role;
use App\Models\User;
use App\Support\Permissions;
use App\Support\RoleCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * GET /api/me/permissions devuelve los permisos del rol logueado en la empresa
 * actual, como array de claves string (la fuente de verdad de Permissions).
 */
class MePermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_operario_gets_only_execution_and_view_detail(): void
    {
        [$user, $companyId] = $this->userWithRole(RoleCatalog::OPERARIO);

        $response = $this->actingAs($user, 'sanctum')
            ->withHeader('X-Company-Id', (string) $companyId)
            ->getJson('/api/me/permissions');

        $response->assertOk();
        $perms = $response->json('data.permissions');
        $this->assertContains('assignments.execute', $perms);
        $this->assertContains('assignments.view_detail', $perms);
        $this->assertNotContains('plannings.manage', $perms);
        $this->assertNotContains('members.assign', $perms);
        $this->assertSame([RoleCatalog::OPERARIO], $response->json('data.roles'));
    }

    public function test_owner_is_view_plus_member_assignment_but_not_operational(): void
    {
        [$user, $companyId] = $this->userWithRole(RoleCatalog::OWNER);

        $perms = $this->actingAs($user, 'sanctum')
            ->withHeader('X-Company-Id', (string) $companyId)
            ->getJson('/api/me/permissions')
            ->assertOk()
            ->json('data.permissions');

        $this->assertContains('plannings.view', $perms);
        $this->assertContains('members.assign', $perms);
        $this->assertNotContains('plannings.manage', $perms);
        $this->assertNotContains('operators.manage', $perms);
        $this->assertNotContains('assignments.execute', $perms);
    }

    public function test_owner_assignable_roles_reflects_delegation(): void
    {
        [$user, $companyId] = $this->userWithRole(RoleCatalog::OWNER);

        $assignable = $this->actingAs($user, 'sanctum')
            ->withHeader('X-Company-Id', (string) $companyId)
            ->getJson('/api/me/permissions')
            ->assertOk()
            ->json('data.assignable_roles');

        $this->assertEqualsCanonicalizing(
            ['seguimiento', 'supervisor', 'rrhh', 'encargado'],
            $assignable,
        );
    }

    public function test_multi_role_user_gets_union_of_permissions(): void
    {
        $company = Company::query()->create(['name' => 'Union Co']);
        $user = User::factory()->create(['company_id' => null]);
        foreach ([RoleCatalog::RRHH, RoleCatalog::ENCARGADO] as $slug) {
            $role = Role::query()->where('slug', $slug)->firstOrFail();
            CompanyMembership::query()->create(['user_id' => $user->id, 'role_id' => $role->id, 'company_id' => $company->id]);
        }

        $perms = $this->actingAs($user, 'sanctum')
            ->withHeader('X-Company-Id', (string) $company->id)
            ->getJson('/api/me/permissions')
            ->assertOk()
            ->json('data.permissions');

        // rrhh aporta operators.manage; encargado aporta plannings.manage.
        $this->assertContains('operators.manage', $perms);
        $this->assertContains('plannings.manage', $perms);
    }

    public function test_payload_keys_match_permissions_catalog(): void
    {
        [$user, $companyId] = $this->userWithRole(RoleCatalog::ENCARGADO);

        $perms = $this->actingAs($user, 'sanctum')
            ->withHeader('X-Company-Id', (string) $companyId)
            ->getJson('/api/me/permissions')
            ->assertOk()
            ->json('data.permissions');

        // Todo lo devuelto es una clave válida del catálogo (sin números mágicos).
        foreach ($perms as $perm) {
            $this->assertContains($perm, Permissions::all());
        }
    }

    /**
     * @return array{0: User, 1: int}
     */
    private function userWithRole(string $roleSlug): array
    {
        $company = Company::query()->create(['name' => 'Perms '.$roleSlug.'-'.uniqid()]);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create(['company_id' => null]);
        CompanyMembership::query()->create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'company_id' => $company->id,
        ]);

        return [$user, (int) $company->id];
    }
}
