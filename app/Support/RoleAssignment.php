<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Cadena de delegación de asignación de roles (gestión de miembros).
 *
 * Define qué roles puede ASIGNAR cada rol. Sale del cuadro de negocio:
 *   - owner (Gte. Compras) asigna seguimiento + supervisor (fila 2) y, por ser
 *     el dueño de la cuenta, también rrhh + encargado.
 *   - supervisor designa rrhh + encargado (fila 3).
 *
 * Los OPERARIOS NO se asignan por acá: son la nómina operativa y se cargan por
 * `/api/operators` (rol rrhh), que además crea el registro de operador con sus
 * datos (dni, etc.). El owner habilita operarios asignando un rrhh.
 *
 * `superadmin` puede asignar cualquier rol (god-mode).
 */
final class RoleAssignment
{
    /** @var array<string, list<string>> */
    public const GRANTABLE_BY = [
        RoleCatalog::OWNER => [
            RoleCatalog::SEGUIMIENTO,
            RoleCatalog::SUPERVISOR,
            RoleCatalog::RRHH,
            RoleCatalog::ENCARGADO,
        ],
        RoleCatalog::SUPERVISOR => [
            RoleCatalog::RRHH,
            RoleCatalog::ENCARGADO,
        ],
    ];

    /**
     * Roles que un conjunto de roles (unión) puede asignar.
     *
     * @param  list<string>  $assignerRoles
     * @return list<string>
     */
    public static function grantableRoles(array $assignerRoles): array
    {
        if (in_array('superadmin', $assignerRoles, true)) {
            return array_keys(RoleCatalog::ALL);
        }

        $set = [];
        foreach ($assignerRoles as $role) {
            foreach (self::GRANTABLE_BY[$role] ?? [] as $grantable) {
                $set[$grantable] = true;
            }
        }

        return array_keys($set);
    }

    /**
     * @param  list<string>  $assignerRoles
     */
    public static function canAssign(array $assignerRoles, string $targetRole): bool
    {
        return in_array($targetRole, self::grantableRoles($assignerRoles), true);
    }
}
