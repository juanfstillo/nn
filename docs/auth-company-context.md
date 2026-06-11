# Auth multi-cuenta: memberships, contexto de empresa y licencias

Estado al 11/06/2026 — Etapas 1 y 2 del [plan de auth](auth-implementation-plan.md) implementadas.
Documenta el modelo de datos nuevo, el header `X-Company-Id`, los códigos de error y el
comportamiento de aprovisionamiento de operarios.

## Modelo

- Un **user** pertenece a N **companies** vía `company_memberships (user_id, role_id, company_id)`.
  La membership define el rol del user **en esa empresa** (puede ser Operario en una y Supervisor en
  otra).
- `users.company_id` quedó **nullable** y solo actúa como "empresa por defecto" para usuarios con
  varias memberships; el código ya no lo usa para scoping.
- Catálogo fijo de roles (tabla `roles`, seedeado por migración y por `RoleSeeder`; slugs estables en
  `App\Support\RoleCatalog`): `owner`, `seguimiento`, `supervisor`, `rrhh`, `encargado`, `operario`.
- **Licencia** por company: `companies.license_expires_at` (date, null = sin vencimiento) y
  `companies.status` (`active` / `suspended`). Cupos de asientos por rol en `company_role_quotas`
  (esquema listo; el enforcement llega con los endpoints de members, Etapa 4).
- Users **invitados**: `users.password` es nullable y `users.activated_at` marca si la cuenta fue
  activada. `user_invitations` (token_hash, expires_at, accepted_at) está creada para el flujo de
  activación por mail (Etapa 4).
- `users.is_superadmin` (bool): dueño de la plataforma. No asignable por API; solo seed/consola.

## Contexto de empresa (request scoping)

Toda ruta dentro del grupo `auth:sanctum` pasa por el middleware `company.context`
(`App\Http\Middleware\ResolveCompanyContext`), que resuelve **sobre qué empresa opera el request**:

1. Si viene el header **`X-Company-Id: <id>`**: debe existir una membership del user en esa company
   (superadmin puede acceder a cualquiera). Si no → `403 COMPANY_FORBIDDEN`.
2. Sin header y **una sola membership**: se usa esa (el front actual no necesita cambios).
3. Sin header y **varias memberships**: se usa la que coincida con `users.company_id` (empresa por
   defecto); si no hay coincidencia → `400 COMPANY_HEADER_REQUIRED`.
4. Sin memberships (usuarios legacy): fallback a `users.company_id`, con rol desconocido.

Resuelta la empresa, el middleware valida la licencia: vencida o company suspendida →
`403 LICENSE_INACTIVE` para todos los endpoints del grupo.

El resultado queda en el container como `App\Support\CompanyContext` (`company`, `roleSlug`).
Controllers, services y FormRequests scopean con `CompanyContext::requireCompanyId()` /
`CompanyContext::current()` — **no volver a leer `users.company_id`** en código nuevo.

### Códigos de error

| HTTP | `error.code` | Cuándo |
|---|---|---|
| 400 | `COMPANY_HEADER_INVALID` | `X-Company-Id` no es un entero |
| 400 | `COMPANY_HEADER_REQUIRED` | varias memberships y no se puede inferir la empresa |
| 403 | `COMPANY_FORBIDDEN` | header de una empresa de la que no sos miembro |
| 403 | `COMPANY_REQUIRED` | sin empresa resolvible (legacy, sin membership ni company_id) |
| 403 | `LICENSE_INACTIVE` | licencia vencida o company suspendida |
| 403 | `OPERATOR_SCOPE_FORBIDDEN` | operario intentando ver/ejecutar tareas ajenas |
| 403 | `OPERATOR_NOT_LINKED` | user con rol operario sin fila vinculada en `operators` |

### GET /api/me

Ahora incluye las memberships (insumo para el selector de cuenta del front):

```json
{
  "data": {
    "name": "Admin",
    "email": "admin@admin.com",
    "memberships": [
      { "company_id": 1, "company": "Default Company", "role": "Gerente de compras / Owner", "role_slug": "owner" }
    ]
  }
}
```

**Pendiente front**: si hay >1 membership, mostrar selector y mandar `X-Company-Id` en cada request.

## Operarios = users con membership Operario

`operators` sigue existiendo como padrón del planificador (3 tablas del core la referencian:
`work_modules`, `assignments`, `plannings`), pero ahora está **vinculada a la identidad** vía
`operators.user_id`:

- `POST /api/operators` (y update con cambio de email) **aprovisiona automáticamente** el user
  (invitado: password null) y su membership Operario, en la misma transacción. El mismo email en otra
  empresa **reutiliza el mismo user** y solo agrega la membership.
- La migración `link_operators_to_users` backfilleó los operators existentes.
- `OperatorResource` expone `user_id`.
- El merge total de columnas (`operator_id` → `users.id` en el planner) queda como deuda mecánica
  opcional; ver plan, Etapa 2.5.

### Scoping de ejecución (fix de seguridad)

Antes, `GET /api/me/assignments` aceptaba cualquier `operator_id` de la empresa: cualquier usuario
autenticado podía ver y completar tareas ajenas. Ahora, con rol **operario**:

- `GET /api/me/assignments` fuerza el operator vinculado al user; `operator_id` ajeno → 403.
- `GET/POST /api/assignments/{id}` (`show`, `start`, `complete`) validan que la tarea sea propia.
- Roles de gestión (owner, supervisor, etc.) conservan la vista completa y el filtro por
  `operator_id`. Usuarios de gestión vinculados al padrón ven por defecto sus propias tareas.

## Migraciones agregadas (orden)

| Migración | Qué hace |
|---|---|
| `add_license_fields_to_companies_table` | `license_expires_at`, `status` |
| `create_company_role_quotas_table` | cupos por rol por company |
| `add_auth_fields_to_users_table` | `is_superadmin`, `activated_at`, password nullable |
| `create_user_invitations_table` | tokens de activación |
| `backfill_roles_and_memberships` | catálogo de 6 roles + membership Owner a users existentes |
| `make_users_company_id_nullable` | company_id deja de ser NOT NULL |
| `link_operators_to_users` | `operators.user_id` + aprovisionamiento de users/memberships existentes |

Modelos nuevos: `Role`, `CompanyMembership`, `CompanyRoleQuota`, `UserInvitation`. Soporte:
`App\Support\RoleCatalog`, `App\Support\CompanyContext`.

## Tests

`CompanyContextTest`, `OperatorUserProvisioningTest`, `MyAssignmentsScopeTest` (14 tests).

⚠️ `phpunit.xml` apunta a la **misma DB que desarrollo** y los tests hacen `migrate:fresh`: correr la
suite borra los datos locales. Configurar una `planner_test` separada está en los riesgos del plan.

## Prueba rápida local

```bash
TOKEN=$(curl -s -X POST http://localhost:8088/api/auth/token \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@admin.com","password":"admin"}' | jq -r .token)

curl -s http://localhost:8088/api/me -H "Authorization: Bearer $TOKEN" | jq .data.memberships

# 403 COMPANY_FORBIDDEN (no sos miembro de la 999)
curl -s http://localhost:8088/api/operators -H "Authorization: Bearer $TOKEN" -H "X-Company-Id: 999"

# OK con tu empresa
curl -s http://localhost:8088/api/operators -H "Authorization: Bearer $TOKEN" -H "X-Company-Id: 1"
```
