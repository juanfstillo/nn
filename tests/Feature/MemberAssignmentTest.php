<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\CompanyRoleQuota;
use App\Models\Role;
use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Gestión de miembros: asignar mails a roles según la cadena de delegación
 * (owner asigna gestión completa; supervisor asigna rrhh+encargado; nadie más),
 * respetando el cupo de la licencia, más el flujo de activación por token.
 */
class MemberAssignmentTest extends TestCase
{
    use RefreshDatabase;

    /** El owner puede asignar seguimiento, supervisor, rrhh y encargado. */
    public function test_owner_can_assign_management_roles(): void
    {
        [$owner, $companyId] = $this->actorWithRole(RoleCatalog::OWNER);

        foreach ([RoleCatalog::SEGUIMIENTO, RoleCatalog::SUPERVISOR, RoleCatalog::RRHH, RoleCatalog::ENCARGADO] as $i => $target) {
            $this->actingAs($owner, 'sanctum');
            $this->withHeader('X-Company-Id', (string) $companyId)
                ->postJson('/api/members', [
                    'email' => "assign-{$target}-{$i}@test.test",
                    'name' => 'Nuevo '.$target,
                    'role' => $target,
                ])
                ->assertCreated()
                ->assertJsonPath('data.role', $target);
        }
    }

    /** El supervisor sólo puede asignar rrhh y encargado, no seguimiento ni supervisor. */
    public function test_supervisor_delegation_scope(): void
    {
        [$supervisor, $companyId] = $this->actorWithRole(RoleCatalog::SUPERVISOR);

        $this->actingAs($supervisor, 'sanctum');
        $this->withHeader('X-Company-Id', (string) $companyId)
            ->postJson('/api/members', ['email' => 'ok-rrhh@test.test', 'role' => RoleCatalog::RRHH])
            ->assertCreated();

        $this->actingAs($supervisor, 'sanctum');
        $this->withHeader('X-Company-Id', (string) $companyId)
            ->postJson('/api/members', ['email' => 'no-supervisor@test.test', 'role' => RoleCatalog::SUPERVISOR])
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'MEMBER_ROLE_FORBIDDEN');
    }

    /** rrhh, encargado, seguimiento y operario no pueden entrar al endpoint de asignación (sin members.assign). */
    public function test_non_assigner_roles_are_blocked_by_permission(): void
    {
        foreach ([RoleCatalog::RRHH, RoleCatalog::ENCARGADO, RoleCatalog::SEGUIMIENTO, RoleCatalog::OPERARIO] as $slug) {
            [$user, $companyId] = $this->actorWithRole($slug);

            $this->actingAs($user, 'sanctum');
            $this->withHeader('X-Company-Id', (string) $companyId)
                ->postJson('/api/members', ['email' => "x-{$slug}@test.test", 'role' => RoleCatalog::ENCARGADO])
                ->assertStatus(403)
                ->assertJsonPath('error.code', 'FORBIDDEN_ROLE');
        }
    }

    /** No se puede asignar operario por acá (la nómina va por /api/operators). */
    public function test_operario_cannot_be_assigned_via_members(): void
    {
        [$owner, $companyId] = $this->actorWithRole(RoleCatalog::OWNER);

        $this->actingAs($owner, 'sanctum');
        $this->withHeader('X-Company-Id', (string) $companyId)
            ->postJson('/api/members', ['email' => 'op@test.test', 'role' => RoleCatalog::OPERARIO])
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'MEMBER_ROLE_FORBIDDEN');
    }

    /** El cupo de la licencia frena la asignación cuando se llena. */
    public function test_quota_is_enforced(): void
    {
        [$owner, $companyId] = $this->actorWithRole(RoleCatalog::OWNER);
        $supervisorRole = Role::query()->where('slug', RoleCatalog::SUPERVISOR)->firstOrFail();

        CompanyRoleQuota::query()->create([
            'company_id' => $companyId,
            'role_id' => $supervisorRole->id,
            'quota' => 1,
        ]);

        $this->actingAs($owner, 'sanctum');
        $this->withHeader('X-Company-Id', (string) $companyId)
            ->postJson('/api/members', ['email' => 'sup1@test.test', 'role' => RoleCatalog::SUPERVISOR])
            ->assertCreated();

        $this->actingAs($owner, 'sanctum');
        $this->withHeader('X-Company-Id', (string) $companyId)
            ->postJson('/api/members', ['email' => 'sup2@test.test', 'role' => RoleCatalog::SUPERVISOR])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'MEMBER_QUOTA_EXCEEDED');
    }

    /** Asignar un rol a un mail nuevo crea un user invitado y devuelve token de activación. */
    public function test_assigning_new_email_creates_invited_user_with_token(): void
    {
        [$owner, $companyId] = $this->actorWithRole(RoleCatalog::OWNER);

        $this->actingAs($owner, 'sanctum');
        $response = $this->withHeader('X-Company-Id', (string) $companyId)
            ->postJson('/api/members', ['email' => 'invited@test.test', 'role' => RoleCatalog::ENCARGADO]);

        $response->assertCreated()
            ->assertJsonPath('data.user_created', true)
            ->assertJsonPath('data.activated', false);

        $this->assertNotNull($response->json('data.invitation_token'));

        $user = User::query()->where('email', 'invited@test.test')->firstOrFail();
        $this->assertNull($user->password);
    }

    /** El flujo de activación: el invitado setea su password con el token y queda logueado. */
    public function test_invited_user_activates_with_token(): void
    {
        [$owner, $companyId] = $this->actorWithRole(RoleCatalog::OWNER);

        $this->actingAs($owner, 'sanctum');
        $token = $this->withHeader('X-Company-Id', (string) $companyId)
            ->postJson('/api/members', ['email' => 'activate-me@test.test', 'role' => RoleCatalog::SUPERVISOR])
            ->assertCreated()
            ->json('data.invitation_token');

        $activated = $this->postJson('/api/auth/activate', ['token' => $token, 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'email']]);

        // Queda logueado por cookie HttpOnly, igual que en el login.
        $cookie = $activated->getCookie('auth_token', false);
        $this->assertNotNull($cookie, 'El activate debe setear la cookie de sesión');
        $this->assertTrue($cookie->isHttpOnly());

        $user = User::query()->where('email', 'activate-me@test.test')->firstOrFail();
        $this->assertNotNull($user->fresh()->password);
        $this->assertNotNull($user->fresh()->activated_at);

        // El mismo token no se puede reusar.
        $this->postJson('/api/auth/activate', ['token' => $token, 'password' => 'other123'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'INVALID_ACTIVATION_TOKEN');
    }

    /** Asignar el mismo mail+rol que ya es miembro no duplica y marca already_member. */
    public function test_assigning_existing_membership_is_idempotent(): void
    {
        [$owner, $companyId] = $this->actorWithRole(RoleCatalog::OWNER);

        $payload = ['email' => 'dup@test.test', 'role' => RoleCatalog::RRHH];

        $this->actingAs($owner, 'sanctum');
        $this->withHeader('X-Company-Id', (string) $companyId)->postJson('/api/members', $payload)->assertCreated();

        $this->actingAs($owner, 'sanctum');
        $this->withHeader('X-Company-Id', (string) $companyId)
            ->postJson('/api/members', $payload)
            ->assertCreated()
            ->assertJsonPath('data.already_member', true);

        $rrhhRole = Role::query()->where('slug', RoleCatalog::RRHH)->firstOrFail();
        $count = CompanyMembership::query()
            ->where('company_id', $companyId)
            ->where('role_id', $rrhhRole->id)
            ->count();
        $this->assertSame(1, $count);
    }

    /** El owner puede revocar; el supervisor no puede revocar a un supervisor (fuera de su delegación). */
    public function test_revoke_respects_delegation(): void
    {
        [$owner, $companyId] = $this->actorWithRole(RoleCatalog::OWNER);

        // owner crea un supervisor
        $this->actingAs($owner, 'sanctum');
        $this->withHeader('X-Company-Id', (string) $companyId)
            ->postJson('/api/members', ['email' => 'sup-revoke@test.test', 'role' => RoleCatalog::SUPERVISOR])
            ->assertCreated();

        $supRole = Role::query()->where('slug', RoleCatalog::SUPERVISOR)->firstOrFail();
        $supMembership = CompanyMembership::query()
            ->where('company_id', $companyId)->where('role_id', $supRole->id)->firstOrFail();

        // Un supervisor del lugar no puede revocar a otro supervisor.
        [$supervisor, ] = $this->actorWithRole(RoleCatalog::SUPERVISOR, $companyId);
        $this->actingAs($supervisor, 'sanctum');
        $this->withHeader('X-Company-Id', (string) $companyId)
            ->deleteJson("/api/members/{$supMembership->id}")
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'MEMBER_ROLE_FORBIDDEN');

        // El owner sí.
        $this->actingAs($owner, 'sanctum');
        $this->withHeader('X-Company-Id', (string) $companyId)
            ->deleteJson("/api/members/{$supMembership->id}")
            ->assertNoContent();
    }

    /**
     * Crea un user con UN rol en una empresa (o en la dada). Devuelve [user, companyId].
     *
     * @return array{0: User, 1: int}
     */
    private function actorWithRole(string $roleSlug, ?int $companyId = null): array
    {
        if ($companyId === null) {
            $companyId = (int) Company::query()->create(['name' => 'Members '.uniqid()])->id;
        }

        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user = User::factory()->create(['company_id' => null]);

        CompanyMembership::query()->create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'company_id' => $companyId,
        ]);

        return [$user, $companyId];
    }
}
