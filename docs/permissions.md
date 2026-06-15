# Matriz de permisos por rol (guards de endpoints)

Estado al 14/06/2026. Cubre los endpoints de negocio existentes (grupo
`auth:sanctum` + `company.context`). El alta de sectores/tareas manual y la
distinción preventiva/correctiva todavía no existen (ver
[auth-implementation-plan.md](auth-implementation-plan.md)).

## Cómo funciona

- Cada permiso ("capability") mapea a una lista de roles en **`app/Support/Permissions.php`**
  (única fuente de verdad). Para cambiar quién puede qué, se edita SOLO ese archivo.
- Cada ruta declara el permiso que requiere con el middleware `permission:<perm>`
  (en `routes/api.php`). Los endpoints no nombran roles.
- El rol se toma del **contexto de empresa** del request (`X-Company-Id` → membership).
  Un usuario puede tener **varios roles en la misma empresa**: se usa la **unión** de
  permisos.
- **`superadmin`** (Marco) tiene god-mode sobre todos los permisos.
- Rol no autorizado → **403 `FORBIDDEN_ROLE`** (incluye el `required_permission`).

## Qué permisos tengo (para el front): `GET /api/me/permissions`

El front no replica la matriz: le pregunta al back qué permisos tiene el usuario en la
empresa actual y arma las vistas con eso. Respuesta:

```json
{
  "data": {
    "company_id": 12,
    "roles": ["owner"],
    "permissions": ["operators.view", "plannings.view", "members.assign", "..."],
    "assignable_roles": ["seguimiento", "supervisor", "rrhh", "encargado"]
  }
}
```

- `permissions`: claves que el usuario **tiene** (las mismas de `Permissions.php`; sin enums
  numéricos que sincronizar). El front chequea por string: `permissions.includes('plannings.manage')`.
- `roles`: su(s) rol(es) en esa empresa. `assignable_roles`: qué roles puede asignar (UI de miembros).

Bajo contexto de empresa: para usuarios multi-cuenta, mandar `X-Company-Id` y se devuelven los
permisos de esa cuenta.

## Roles (slug)

`owner` (Gte. Compras) · `seguimiento` · `supervisor` (Gte/Supervisor de Servicios) ·
`rrhh` · `encargado` · `operario`

## Matriz permiso → roles

| Permiso | Roles | Origen |
|---|---|---|
| `operators.view` | owner, seguimiento, supervisor, rrhh, encargado | inferido |
| `operators.manage` | rrhh | **cuadro** (fila 4) |
| `plannings.view` | owner, seguimiento, supervisor, encargado | inferido |
| `plannings.manage` | encargado | **cuadro** (fila 7) |
| `tasks.view` | owner, seguimiento, supervisor, encargado | inferido |
| `metrics.view` | owner, seguimiento, supervisor, encargado | **cuadro** (filas 11-12) + owner inferido |
| `plans.import` | seguimiento, encargado | inferido |
| `assignments.execute` | operario | **cuadro** (fila 10) |
| `assignments.view_detail` | owner, seguimiento, supervisor, encargado, operario | cuadro + inferido |
| `members.view` | owner, seguimiento, supervisor, rrhh | cuadro + inferido |
| `members.assign` | owner, supervisor | **cuadro** (filas 2-3) |

### Cadena de delegación de asignación de roles (`app/Support/RoleAssignment.php`)

`members.assign` habilita el endpoint, pero **qué rol** puede asignar cada uno lo limita la cadena:

| Quién asigna | Puede asignar |
|---|---|
| **owner** (Gte. Compras) | seguimiento, supervisor, rrhh, encargado |
| **supervisor** | rrhh, encargado |

Los **operarios NO se asignan por acá**: son la nómina operativa y se cargan por `/api/operators`
(rol `rrhh`), que además crea el registro de operador con sus datos. El owner habilita operarios
asignando un `rrhh`. Cupos de la licencia (`company_role_quotas`) se validan en cada asignación
(`MEMBER_QUOTA_EXCEEDED` si no quedan asientos).

**El owner ve todo pero no opera**: tiene los `.view` + `members.assign`, pero NO `*.manage`,
`*.execute` ni `operators.manage`. Asigna roles para que otros hagan funcionar el plan; no edita
tareas ni ejecuta (para eso contrata los roles operativos).

## Endpoint → permiso

| Método | Endpoint | Permiso |
|---|---|---|
| GET | /api/operators | operators.view |
| POST/PUT/DELETE | /api/operators[/{id}] | operators.manage |
| GET | /api/plannings, /plannings/{id}, /plannings/{id}/full | plannings.view |
| POST/PUT/DELETE | /api/plannings[/{id}] | plannings.manage |
| POST | /api/plannings/{id}/assign-operator, /work-modules, /duplicate, /duplicate-week | plannings.manage |
| GET | /api/work-modules | plannings.view |
| POST/PATCH/DELETE | /api/work-modules[/{id}][/assignments\|/reorder] | plannings.manage |
| GET | /api/tasks | tasks.view |
| GET | /api/metrics/planning | metrics.view |
| POST | /api/plans/import | plans.import |
| GET | /api/assignments/{id} | assignments.view_detail |
| POST | /api/assignments/bulk, /{id}/move; DELETE /{id} | plannings.manage |
| POST | /api/assignments/{id}/start, /{id}/complete | assignments.execute |
| GET | /api/members | members.view |
| POST/DELETE | /api/members[/{id}] | members.assign (+ cadena de delegación) |
| POST | /api/auth/activate | — (público: el invitado setea su password con el token) |
| GET | /api/me/permissions | — (devuelve los permisos del rol en la empresa actual) |
| GET | /api/me, /api/me/assignments; POST /api/me/password | — (self-service, cualquier autenticado) |

El operario en `/me/assignments` y en el detalle/ejecución queda **acotado a SUS
propias tareas** (scope en el controller, además del guard de rol).

## Pendiente de confirmar con negocio (asignaciones inferidas)

1. **`owner` (Gte. de Compras)**: en el cuadro solo gestiona usuarios (Etapa 4). Acá se le
   dio acceso de **lectura** a su cuenta (plannings/operarios/tareas/métricas). ¿Correcto?
2. **`metrics.view`**: el cuadro restringe el resumen **mensual** a seguimiento+supervisor
   (sin encargado). Hoy hay un solo endpoint por rango, así que no se separa mensual del
   resto. ¿Hace falta separarlo?
3. **`plannings.manage` = solo encargado**: cuando se modele "correctivos" (filas 5/8),
   probablemente sume `seguimiento`.
4. **`assignments.execute` = solo operario**: ¿un encargado/supervisor debería poder
   marcar start/complete en lugar del operario?
5. **`plans.import`**: inferido (seguimiento, encargado). El cuadro no lo menciona.

## Endpoints que siguen PÚBLICOS (decisión aparte, no en esta matriz)

`/api/planner/*` (8) y `/api/companies`, `/api/companies/{id}/locations`,
`/api/locations/{id}/areas` (3) no tienen auth. Exponen datos de negocio; hay que
decidir si protegerlos.

## Tests

`tests/Feature/EndpointPermissionsTest.php` — un test por endpoint+método, con comentario
de qué hace y qué roles acceden. Verifica que los roles permitidos pasen el guard y el
resto reciba 403.
