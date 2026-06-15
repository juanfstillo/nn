<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\CompanyContext;
use App\Support\Permissions;
use App\Support\RoleAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Devuelve los permisos del usuario logueado en la empresa actual, para que el
 * front arme las vistas (mostrar/ocultar acciones) sin replicar la matriz.
 *
 * Las claves de permiso son las mismas de `App\Support\Permissions` (única
 * fuente de verdad): el front chequea por string (`permissions.includes(...)`),
 * sin enums numéricos que haya que sincronizar.
 */
final class PermissionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $context = CompanyContext::current();
        $roles = $context?->roles() ?? [];

        return response()->json([
            'data' => [
                'company_id' => $context?->companyId(),
                'roles' => $roles,
                // Permisos que TIENE el usuario en esta empresa.
                'permissions' => Permissions::forRoles($roles),
                // Roles que puede asignar (para la UI de gestión de miembros).
                'assignable_roles' => RoleAssignment::grantableRoles($roles),
            ],
        ]);
    }
}
