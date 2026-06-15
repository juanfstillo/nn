<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Matriz de autorización por rol (única fuente de verdad).
 *
 * Cada permiso ("capability") mapea a la lista de role slugs que lo tienen.
 * Los endpoints declaran qué permiso requieren (middleware `permission:<perm>`);
 * nunca nombran roles directamente. Para cambiar quién puede qué, se edita
 * SOLO este archivo.
 *
 * Origen de cada asignación:
 *   [DOC]      → sale explícito del cuadro de roles de negocio (Check, filas 1-12).
 *   [INFERIDO] → no está en el cuadro; es una inferencia razonable a confirmar.
 *
 * Roles (ver RoleCatalog): owner, seguimiento, supervisor, rrhh, encargado, operario.
 *
 * Nota sobre `owner` (Gte. de Compras): en el cuadro su único rol operativo es la
 * gestión de usuarios (Etapa 4, aún no construida). Acá se le da además acceso de
 * LECTURA a su cuenta (es el cliente que paga) — todo marcado [INFERIDO].
 * `superadmin` (Marco) no figura en esta matriz: el middleware le da god-mode.
 */
final class Permissions
{
    /** @var array<string, list<string>> */
    public const MAP = [
        // ── Operarios (nómina) ────────────────────────────────────────────
        // Ver la nómina: roles operativos de gestión. [INFERIDO]
        'operators.view' => ['owner', 'seguimiento', 'supervisor', 'rrhh', 'encargado'],
        // Crear/editar/borrar operarios: "Carga nómina de operarios" → RRHH (fila 4). [DOC]
        'operators.manage' => ['rrhh'],

        // ── Planificaciones / módulos / asignaciones (planificar) ─────────
        // Ver planificaciones: gestión que trabaja con el programa. [INFERIDO]
        'plannings.view' => ['owner', 'seguimiento', 'supervisor', 'encargado'],
        // Planificar (crear/editar/borrar plannings, módulos, asignaciones):
        // "Planifica tareas preventivas" → Encargado (fila 7). [DOC]
        // (seguimiento podría sumarse cuando se modele "correctivos", filas 5/8.)
        'plannings.manage' => ['encargado'],

        // ── Catálogo de tareas ────────────────────────────────────────────
        // Ver catálogo para armar el calendario. [INFERIDO]
        'tasks.view' => ['owner', 'seguimiento', 'supervisor', 'encargado'],

        // ── Métricas / resúmenes de gestión ───────────────────────────────
        // "Visualiza resumen diario/semanal/quincenal/mensual" → seguimiento,
        // supervisor, encargado (filas 11-12); owner sumado por ser el cliente. [DOC/INFERIDO]
        // (El cuadro restringe el resumen MENSUAL a seguimiento+supervisor; esa
        // distinción por rango no se aplica acá — un solo endpoint por rango.)
        'metrics.view' => ['owner', 'seguimiento', 'supervisor', 'encargado'],

        // ── Import de planes (Planner) ────────────────────────────────────
        // Quién importa un plan previo. [INFERIDO]
        'plans.import' => ['seguimiento', 'encargado'],

        // ── Gestión de miembros (asignar mails a roles) ───────────────────
        // Ver la lista de miembros y sus roles. [DOC/INFERIDO]
        'members.view' => ['owner', 'seguimiento', 'supervisor', 'rrhh'],
        // Asignar/revocar roles. Quiénes asignan (= claves de RoleAssignment::GRANTABLE_BY):
        // owner (fila 2) y supervisor (fila 3). El rol concreto que cada uno puede
        // asignar lo limita la cadena de delegación (RoleAssignment). [DOC]
        'members.assign' => ['owner', 'supervisor'],

        // ── Ejecución de tareas (operario) ────────────────────────────────
        // "Visualiza programa, ejecuta y registra" → Operario (fila 10). [DOC]
        'assignments.execute' => ['operario'],
        // Ver el detalle de una asignación: gestión (todas) + operario (las
        // propias; el scope a "propias" lo aplica el controller). [DOC/INFERIDO]
        'assignments.view_detail' => ['owner', 'seguimiento', 'supervisor', 'encargado', 'operario'],
    ];

    /**
     * ¿El rol tiene el permiso? `superadmin` siempre sí (god-mode de plataforma).
     */
    public static function allows(?string $roleSlug, string $permission): bool
    {
        if ($roleSlug === null) {
            return false;
        }

        return self::allowsAny([$roleSlug], $permission);
    }

    /**
     * ¿Alguno de los roles tiene el permiso? (unión). `superadmin` siempre sí.
     *
     * @param  list<string>  $roleSlugs
     */
    public static function allowsAny(array $roleSlugs, string $permission): bool
    {
        if (in_array('superadmin', $roleSlugs, true)) {
            return true;
        }

        $granted = self::MAP[$permission] ?? [];

        foreach ($roleSlugs as $slug) {
            if (in_array($slug, $granted, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string> roles que tienen el permiso (sin superadmin).
     */
    public static function rolesFor(string $permission): array
    {
        return self::MAP[$permission] ?? [];
    }

    /**
     * Permisos que tiene un conjunto de roles (unión). `superadmin` → todos.
     * Es lo que devuelve el endpoint para que el front arme las vistas.
     *
     * @param  list<string>  $roleSlugs
     * @return list<string>
     */
    public static function forRoles(array $roleSlugs): array
    {
        if (in_array('superadmin', $roleSlugs, true)) {
            return array_keys(self::MAP);
        }

        $granted = [];
        foreach (self::MAP as $permission => $roles) {
            foreach ($roleSlugs as $slug) {
                if (in_array($slug, $roles, true)) {
                    $granted[] = $permission;
                    break;
                }
            }
        }

        return $granted;
    }

    /**
     * @return list<string> todas las claves de permiso del catálogo.
     */
    public static function all(): array
    {
        return array_keys(self::MAP);
    }
}
