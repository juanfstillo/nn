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

/**
 * Tests de autorización por rol, uno por endpoint+método.
 *
 * Cada test declara los roles permitidos. El helper recorre los 6 roles del
 * catálogo y verifica:
 *   - rol permitido    → la respuesta NO es 403 (el guard lo deja pasar; puede
 *                        terminar en 200/404/422 según el caso, no importa).
 *   - rol no permitido → la respuesta ES 403 (el guard lo frena).
 *
 * Se usan IDs inexistentes a propósito en las rutas con {id}: el middleware de
 * permiso corre ANTES del controller, así que un rol permitido llega al 404 (no
 * 403) y eso ya prueba que el guard lo autorizó.
 */
class EndpointPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private const ALL = ['owner', 'seguimiento', 'supervisor', 'rrhh', 'encargado', 'operario'];

    // ─────────────────────────────────────────────────────────────────────
    //  OPERARIOS (nómina)
    // ─────────────────────────────────────────────────────────────────────

    /** GET /api/operators — lista la nómina de operarios. Permitido: owner, seguimiento, supervisor, rrhh, encargado. */
    public function test_get_operators(): void
    {
        $this->assertRoles('GET', '/api/operators', ['owner', 'seguimiento', 'supervisor', 'rrhh', 'encargado']);
    }

    /** POST /api/operators — alta de operario (carga de nómina). Permitido: rrhh. */
    public function test_post_operators(): void
    {
        $this->assertRoles('POST', '/api/operators', ['rrhh']);
    }

    /** PUT /api/operators/{id} — edita un operario. Permitido: rrhh. */
    public function test_put_operator(): void
    {
        $this->assertRoles('PUT', '/api/operators/999999', ['rrhh']);
    }

    /** DELETE /api/operators/{id} — baja de un operario. Permitido: rrhh. */
    public function test_delete_operator(): void
    {
        $this->assertRoles('DELETE', '/api/operators/999999', ['rrhh']);
    }

    // ─────────────────────────────────────────────────────────────────────
    //  PLANNINGS
    // ─────────────────────────────────────────────────────────────────────

    /** GET /api/plannings — lista planificaciones. Permitido: owner, seguimiento, supervisor, encargado. */
    public function test_get_plannings(): void
    {
        $this->assertRoles('GET', '/api/plannings', ['owner', 'seguimiento', 'supervisor', 'encargado']);
    }

    /** GET /api/plannings/{id} — detalle de planificación. Permitido: owner, seguimiento, supervisor, encargado. */
    public function test_get_planning(): void
    {
        $this->assertRoles('GET', '/api/plannings/999999', ['owner', 'seguimiento', 'supervisor', 'encargado']);
    }

    /** GET /api/plannings/{id}/full — planificación completa. Permitido: owner, seguimiento, supervisor, encargado. */
    public function test_get_planning_full(): void
    {
        $this->assertRoles('GET', '/api/plannings/999999/full', ['owner', 'seguimiento', 'supervisor', 'encargado']);
    }

    /** POST /api/plannings — crea planificación. Permitido: encargado. */
    public function test_post_plannings(): void
    {
        $this->assertRoles('POST', '/api/plannings', ['encargado']);
    }

    /** PUT /api/plannings/{id} — edita planificación. Permitido: encargado. */
    public function test_put_planning(): void
    {
        $this->assertRoles('PUT', '/api/plannings/999999', ['encargado']);
    }

    /** DELETE /api/plannings/{id} — elimina planificación. Permitido: encargado. */
    public function test_delete_planning(): void
    {
        $this->assertRoles('DELETE', '/api/plannings/999999', ['encargado']);
    }

    /** POST /api/plannings/{id}/assign-operator — asigna operario a la planificación. Permitido: encargado. */
    public function test_post_planning_assign_operator(): void
    {
        $this->assertRoles('POST', '/api/plannings/999999/assign-operator', ['encargado']);
    }

    /** POST /api/plannings/{id}/work-modules — crea módulo dentro de la planificación. Permitido: encargado. */
    public function test_post_planning_work_modules(): void
    {
        $this->assertRoles('POST', '/api/plannings/999999/work-modules', ['encargado']);
    }

    /** POST /api/plannings/{id}/duplicate — duplica la planificación. Permitido: encargado. */
    public function test_post_planning_duplicate(): void
    {
        $this->assertRoles('POST', '/api/plannings/999999/duplicate', ['encargado']);
    }

    /** POST /api/plannings/{id}/duplicate-week — duplica la semana. Permitido: encargado. */
    public function test_post_planning_duplicate_week(): void
    {
        $this->assertRoles('POST', '/api/plannings/999999/duplicate-week', ['encargado']);
    }

    // ─────────────────────────────────────────────────────────────────────
    //  WORK MODULES
    // ─────────────────────────────────────────────────────────────────────

    /** GET /api/work-modules — lista módulos de trabajo. Permitido: owner, seguimiento, supervisor, encargado. */
    public function test_get_work_modules(): void
    {
        $this->assertRoles('GET', '/api/work-modules', ['owner', 'seguimiento', 'supervisor', 'encargado']);
    }

    /** POST /api/work-modules — crea módulo de trabajo. Permitido: encargado. */
    public function test_post_work_modules(): void
    {
        $this->assertRoles('POST', '/api/work-modules', ['encargado']);
    }

    /** PATCH /api/work-modules/{id} — edita módulo de trabajo. Permitido: encargado. */
    public function test_patch_work_module(): void
    {
        $this->assertRoles('PATCH', '/api/work-modules/999999', ['encargado']);
    }

    /** DELETE /api/work-modules/{id} — elimina módulo de trabajo. Permitido: encargado. */
    public function test_delete_work_module(): void
    {
        $this->assertRoles('DELETE', '/api/work-modules/999999', ['encargado']);
    }

    /** POST /api/work-modules/{id}/assignments — agrega asignación al módulo. Permitido: encargado. */
    public function test_post_work_module_assignments(): void
    {
        $this->assertRoles('POST', '/api/work-modules/999999/assignments', ['encargado']);
    }

    /** PATCH /api/work-modules/{id}/reorder — reordena asignaciones del módulo. Permitido: encargado. */
    public function test_patch_work_module_reorder(): void
    {
        $this->assertRoles('PATCH', '/api/work-modules/999999/reorder', ['encargado']);
    }

    // ─────────────────────────────────────────────────────────────────────
    //  ASSIGNMENTS
    // ─────────────────────────────────────────────────────────────────────

    /** POST /api/assignments/bulk — sincroniza asignaciones en lote (planificar). Permitido: encargado. */
    public function test_post_assignments_bulk(): void
    {
        $this->assertRoles('POST', '/api/assignments/bulk', ['encargado']);
    }

    /** GET /api/assignments/{id} — detalle de asignación. Permitido: owner, seguimiento, supervisor, encargado, operario (operario solo las propias, scope en controller). */
    public function test_get_assignment_detail(): void
    {
        $this->assertRoles('GET', '/api/assignments/999999', ['owner', 'seguimiento', 'supervisor', 'encargado', 'operario']);
    }

    /** POST /api/assignments/{id}/move — mueve asignación de módulo. Permitido: encargado. */
    public function test_post_assignment_move(): void
    {
        $this->assertRoles('POST', '/api/assignments/999999/move', ['encargado']);
    }

    /** DELETE /api/assignments/{id} — elimina asignación. Permitido: encargado. */
    public function test_delete_assignment(): void
    {
        $this->assertRoles('DELETE', '/api/assignments/999999', ['encargado']);
    }

    /** POST /api/assignments/{id}/start — el operario inicia su tarea. Permitido: operario. */
    public function test_post_assignment_start(): void
    {
        $this->assertRoles('POST', '/api/assignments/999999/start', ['operario']);
    }

    /** POST /api/assignments/{id}/complete — el operario completa su tarea. Permitido: operario. */
    public function test_post_assignment_complete(): void
    {
        $this->assertRoles('POST', '/api/assignments/999999/complete', ['operario']);
    }

    // ─────────────────────────────────────────────────────────────────────
    //  CATÁLOGO / MÉTRICAS / IMPORT
    // ─────────────────────────────────────────────────────────────────────

    /** GET /api/tasks — catálogo de tareas para el calendario. Permitido: owner, seguimiento, supervisor, encargado. */
    public function test_get_tasks(): void
    {
        $this->assertRoles('GET', '/api/tasks', ['owner', 'seguimiento', 'supervisor', 'encargado']);
    }

    /** GET /api/metrics/planning — resúmenes de gestión. Permitido: owner, seguimiento, supervisor, encargado. */
    public function test_get_metrics_planning(): void
    {
        $this->assertRoles('GET', '/api/metrics/planning', ['owner', 'seguimiento', 'supervisor', 'encargado']);
    }

    /** POST /api/plans/import — importa un plan del Planner. Permitido: seguimiento, encargado. */
    public function test_post_plans_import(): void
    {
        $this->assertRoles('POST', '/api/plans/import', ['seguimiento', 'encargado'], ['companyName' => 'X', 'sectors' => []]);
    }

    // ─────────────────────────────────────────────────────────────────────
    //  GESTIÓN DE MIEMBROS
    // ─────────────────────────────────────────────────────────────────────

    /** GET /api/members — lista miembros y roles. Permitido: owner, seguimiento, supervisor, rrhh. */
    public function test_get_members(): void
    {
        $this->assertRoles('GET', '/api/members', ['owner', 'seguimiento', 'supervisor', 'rrhh']);
    }

    /** POST /api/members — asigna un mail a un rol (cadena de delegación). Permitido: owner, supervisor. */
    public function test_post_members(): void
    {
        $this->assertRoles('POST', '/api/members', ['owner', 'supervisor']);
    }

    /** DELETE /api/members/{id} — revoca una membresía. Permitido: owner, supervisor. */
    public function test_delete_member(): void
    {
        $this->assertRoles('DELETE', '/api/members/999999', ['owner', 'supervisor']);
    }

    // ─────────────────────────────────────────────────────────────────────
    //  SELF-SERVICE (sin guard de rol) + SUPERADMIN god-mode
    // ─────────────────────────────────────────────────────────────────────

    /**
     * GET /api/me/assignments — tareas propias del día. Self-service: cualquier
     * autenticado. El operario queda scopeado a SU operator vinculado; si no tiene
     * operator vinculado, el controller responde 403 OPERATOR_NOT_LINKED.
     */
    public function test_get_my_assignments_self_service(): void
    {
        // Management role: ve todo, sin restricción de rol.
        [$encargado, $companyId] = $this->userWithRole('encargado');
        $this->actingAs($encargado, 'sanctum');
        $this->withHeader('X-Company-Id', (string) $companyId)
            ->getJson('/api/me/assignments')
            ->assertOk();

        // Operario CON operator vinculado: ve lo suyo.
        [$operario, $opCompanyId] = $this->userWithRole('operario');
        Operator::query()->create([
            'company_id' => $opCompanyId,
            'user_id' => $operario->id,
            'name' => 'Op Self',
            'email' => 'op-self-'.$operario->id.'@test.test',
            'dni' => 'SELF-'.$operario->id,
            'status' => Operator::STATUS_ACTIVE,
        ]);
        $this->actingAs($operario, 'sanctum');
        $this->withHeader('X-Company-Id', (string) $opCompanyId)
            ->getJson('/api/me/assignments')
            ->assertOk();

        // Operario SIN operator vinculado: 403 OPERATOR_NOT_LINKED.
        [$operario2, $opCompanyId2] = $this->userWithRole('operario');
        $this->actingAs($operario2, 'sanctum');
        $this->withHeader('X-Company-Id', (string) $opCompanyId2)
            ->getJson('/api/me/assignments')
            ->assertStatus(403)
            ->assertJsonPath('error.code', 'OPERATOR_NOT_LINKED');
    }

    /**
     * El superadmin (Marco) tiene god-mode sobre endpoints de negocio: con
     * X-Company-Id de cualquier empresa, el guard de permisos lo deja pasar
     * aunque no sea miembro ni tenga el rol del endpoint.
     */
    public function test_superadmin_bypasses_permission_guard(): void
    {
        $company = Company::query()->create(['name' => 'SA Bypass Co']);
        $marco = User::factory()->create(['company_id' => null]);
        $marco->forceFill(['is_superadmin' => true])->save();

        $this->actingAs($marco, 'sanctum');

        // POST /plannings normalmente es solo encargado; superadmin pasa el guard.
        $this->withHeader('X-Company-Id', (string) $company->id)
            ->postJson('/api/plannings', [])
            ->assertStatus(422); // pasó el guard (no 403); cae en validación.
    }

    // ─────────────────────────────────────────────────────────────────────
    //  Helpers
    // ─────────────────────────────────────────────────────────────────────

    /**
     * @param  list<string>  $allowed
     * @param  array<string, mixed>  $body
     */
    private function assertRoles(string $method, string $uri, array $allowed, array $body = []): void
    {
        foreach (self::ALL as $slug) {
            [$user, $companyId] = $this->userWithRole($slug);

            $this->actingAs($user, 'sanctum');

            $response = $this->withHeader('X-Company-Id', (string) $companyId)
                ->json($method, $uri, $body);

            if (in_array($slug, $allowed, true)) {
                $this->assertNotSame(
                    403,
                    $response->status(),
                    "El rol '{$slug}' DEBERÍA poder acceder a {$method} {$uri} (status {$response->status()})",
                );
            } else {
                $this->assertSame(
                    403,
                    $response->status(),
                    "El rol '{$slug}' NO debería acceder a {$method} {$uri} (status {$response->status()})",
                );
            }
        }
    }

    /**
     * Crea una empresa activa + user + membership con el rol dado.
     *
     * @return array{0: User, 1: int}
     */
    private function userWithRole(string $roleSlug): array
    {
        $company = Company::query()->create(['name' => 'Perm '.$roleSlug.'-'.uniqid()]);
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
