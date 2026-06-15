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

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_token_requires_valid_credentials(): void
    {
        $this->makeSuperadmin('marco@check.test');

        $this->postJson('/api/admin/auth/token', [
            'email' => 'marco@check.test',
            'password' => 'wrong',
        ])->assertStatus(401);
    }

    public function test_admin_token_rejected_for_non_superadmin(): void
    {
        User::factory()->create([
            'email' => 'regular@check.test',
            'company_id' => null,
        ]);

        $this->postJson('/api/admin/auth/token', [
            'email' => 'regular@check.test',
            'password' => 'password',
        ])->assertStatus(401);
    }

    public function test_superadmin_gets_short_lived_admin_token(): void
    {
        $this->makeSuperadmin('marco@check.test');

        $response = $this->postJson('/api/admin/auth/token', [
            'email' => 'marco@check.test',
            'password' => 'password',
        ]);

        $response->assertOk();
        $this->assertNotEmpty($response->json('token'));
        $this->assertNotEmpty($response->json('expires_at'));
    }

    public function test_regular_app_token_cannot_access_admin_routes(): void
    {
        $this->makeSuperadmin('marco@check.test');

        $appToken = $this->postJson('/api/auth/token', [
            'email' => 'marco@check.test',
            'password' => 'password',
        ])->assertOk()->json('token');

        $this->withToken($appToken)
            ->getJson('/api/admin/companies')
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'ADMIN_TOKEN_REQUIRED');
    }

    public function test_non_superadmin_cannot_access_admin_routes(): void
    {
        $user = User::factory()->create(['company_id' => null]);

        $this->actingAs($user, 'sanctum');

        $this->getJson('/api/admin/companies')
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'SUPERADMIN_REQUIRED');
    }

    public function test_admin_key_enforced_when_configured(): void
    {
        config(['app.admin_key' => 'super-secret-key']);

        $this->makeSuperadmin('marco@check.test');

        // Sin header → 403 incluso con credenciales válidas.
        $this->postJson('/api/admin/auth/token', [
            'email' => 'marco@check.test',
            'password' => 'password',
        ])->assertStatus(403)->assertJsonPath('error.code', 'ADMIN_KEY_INVALID');

        // Header incorrecto → 403.
        $this->withHeader('X-Admin-Key', 'nope')->postJson('/api/admin/auth/token', [
            'email' => 'marco@check.test',
            'password' => 'password',
        ])->assertStatus(403);

        // Header correcto → 200.
        $this->withHeader('X-Admin-Key', 'super-secret-key')->postJson('/api/admin/auth/token', [
            'email' => 'marco@check.test',
            'password' => 'password',
        ])->assertOk();
    }

    public function test_admin_creates_company_with_license_quotas_and_invited_owner(): void
    {
        $token = $this->adminToken();

        $response = $this->withToken($token)->postJson('/api/admin/companies', [
            'name' => 'Teatro Colón',
            'owner_email' => 'owner@teatro.test',
            'owner_name' => 'Dueño Teatro',
            'license_expires_at' => '2027-06-30',
            'quotas' => ['operario' => 20, 'supervisor' => 2],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Teatro Colón')
            ->assertJsonPath('data.owner.invited', true);

        $company = Company::query()->where('name', 'Teatro Colón')->firstOrFail();
        $this->assertSame('2027-06-30', $company->license_expires_at?->toDateString());

        $owner = User::query()->where('email', 'owner@teatro.test')->firstOrFail();
        $this->assertNull($owner->password);

        $ownerRole = Role::query()->where('slug', RoleCatalog::OWNER)->firstOrFail();
        $this->assertDatabaseHas('company_memberships', [
            'user_id' => $owner->id,
            'role_id' => $ownerRole->id,
            'company_id' => $company->id,
        ]);

        $this->assertSame(2, $company->roleQuotas()->count());
    }

    public function test_admin_company_creation_rejects_unknown_role_slug(): void
    {
        $token = $this->adminToken();

        $this->withToken($token)->postJson('/api/admin/companies', [
            'name' => 'Bad Quotas Co',
            'owner_email' => 'bad@quotas.test',
            'quotas' => ['gerente-general' => 5],
        ])->assertStatus(422)->assertJsonPath('error.code', 'INVALID_ROLE_SLUG');
    }

    public function test_admin_can_renew_and_suspend_license(): void
    {
        $token = $this->adminToken();

        $company = Company::query()->create(['name' => 'Renewal Co']);

        $this->withToken($token)->patchJson("/api/admin/companies/{$company->id}", [
            'license_expires_at' => '2030-01-01',
            'status' => 'suspended',
        ])->assertOk()
            ->assertJsonPath('data.status', 'suspended')
            ->assertJsonPath('data.license_active', false);
    }

    public function test_company_create_command_provisions_account(): void
    {
        $this->artisan('company:create', [
            'name' => 'Cmd Co',
            '--owner' => 'cmd-owner@check.test',
            '--expires' => '2027-12-31',
            '--quota' => ['operario:10', 'rrhh:1'],
        ])->assertExitCode(0);

        $company = Company::query()->where('name', 'Cmd Co')->firstOrFail();
        $this->assertSame('2027-12-31', $company->license_expires_at?->toDateString());
        $this->assertSame(2, $company->roleQuotas()->count());

        $owner = User::query()->where('email', 'cmd-owner@check.test')->firstOrFail();
        $this->assertNull($owner->password);
        $this->assertSame(1, CompanyMembership::query()->where('user_id', $owner->id)->count());
    }

    public function test_make_superadmin_command_sets_flag(): void
    {
        $user = User::factory()->create(['company_id' => null]);

        $this->artisan('user:make-superadmin', ['email' => $user->email])
            ->assertExitCode(0);

        $this->assertTrue($user->fresh()->is_superadmin);
    }

    private function makeSuperadmin(string $email): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'company_id' => null,
        ]);
        $user->forceFill(['is_superadmin' => true])->save();

        return $user;
    }

    private function adminToken(): string
    {
        $this->makeSuperadmin('marco-fixture@check.test');

        return $this->postJson('/api/admin/auth/token', [
            'email' => 'marco-fixture@check.test',
            'password' => 'password',
        ])->assertOk()->json('token');
    }
}
