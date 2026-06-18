# Plan de implementación: Auth real, multi-cuenta y licencias (sin proveedor externo)

> Decisión de fondo (ya discutida): auth local sobre Sanctum (ya en uso), roles/memberships/licencias
> en MySQL como única fuente de verdad. Sin Supabase. Google login opcional al final vía Socialite.

## Estado actual relevante

- Sanctum funcionando (`POST /api/auth/token`, middleware `auth:sanctum`).
- `users.company_id` NOT NULL: cada user clavado a UNA empresa. El scoping por empresa se hace con
  `$request->user()->company_id` en ~8 controllers (Operator, Task, WorkModule, Planning,
  PlanningMetrics, Assignment, Company...). **Este es el principal punto de refactor.**
- `company_memberships` (user_id, role_id, company_id, soft deletes, unique compuesto) **ya existe y
  no se usa**. Es la base del multi-cuenta.
- `roles` existe, vacía, sin seeder.
- No hay RBAC: cualquier user autenticado puede todo.
- No hay envío de mails configurado.

## Modelo objetivo

- `companies` = la "cuenta/cliente" que paga la licencia (un lugar de limpieza, ej. Teatro Colón).
- Un user pertenece a N companies vía `company_memberships`, con un rol **por membership**.
- La licencia define vencimiento + cupos de asientos por rol.
- Roles (catálogo fijo seedeado): Gerente de compras / Owner, Responsable de seguimiento y control,
  Supervisor de servicio, Responsable RRHH, Encargado de servicio, Operario.
- Superadmin (dueño de la app) es un flag a nivel plataforma, NO un rol de membership.

---

## Etapa 1 — Esquema de licencias y memberships (tamaño: S) — ✅ HECHA (11/06/2026)

Migraciones:

1. `companies`: agregar `license_expires_at` (date, nullable), `status` (active/suspended).
2. Crear `company_role_quotas` (`company_id`, `role_id`, `quota` int, unique compuesto).
3. `users`: agregar `is_superadmin` (bool, default false), `activated_at` (nullable); hacer
   `password` nullable (users invitados aún no tienen).
4. Crear `user_invitations` (`user_id`, `token_hash`, `expires_at`, `accepted_at`) — o reutilizar el
   password broker de Laravel con un mailable distinto; a criterio del equipo.
5. `RoleSeeder` con el catálogo de 6 roles (slug estable, ej. `owner`, `operario`...).
6. Backfill: por cada user existente, crear membership (user, su company_id, rol Owner o el que
   corresponda).

**No** se elimina `users.company_id` todavía (lo usa todo el código); se revierte el NOT NULL en la
Etapa 2.

## Etapa 2 — Contexto de cuenta: multi-tenant real (tamaño: M, el refactor grande) — ✅ HECHA (11/06/2026)

> Implementación: `App\Support\CompanyContext` + middleware `ResolveCompanyContext` (alias
> `company.context`, aplicado al grupo `auth:sanctum`). Controllers, services y FormRequests ya no
> leen `users.company_id`: todo pasa por el contexto. Usuarios legacy sin membership siguen
> funcionando vía fallback a `users.company_id` (rol desconocido). El chequeo de licencia
> (`LICENSE_INACTIVE`) ya corre en este middleware, adelantado de la Etapa 3.
> Tests: `CompanyContextTest`, `OperatorUserProvisioningTest`, `MyAssignmentsScopeTest`.

1. Middleware `ResolveCompanyContext`: lee header `X-Company-Id`, valida que exista membership
   activa (user, company) y que la company esté activa; inyecta `CurrentCompany` (company + rol del
   user en ella) en el container. Sin header y con una sola membership → se asume esa (compatibilidad).
2. Refactor de los ~15 call sites de `$request->user()->company_id` → contexto resuelto. Es mecánico
   pero hay que testear cada endpoint.
3. `GET /api/me`: devolver memberships `[{company, role}]`. El front agrega selector de cuenta cuando
   hay más de una y manda el header en cada request.
4. Migración: `users.company_id` vuelve a nullable (queda como "empresa por defecto" o se elimina más
   adelante).
5. **Vincular `operators` a `users`** (decisión final, ajustada al implementar): la identidad vive en
   `users` + membership Operario; `operators` queda como padrón del planificador con FK
   `operators.user_id`, porque 3 tablas (`work_modules`, `assignments`, `plannings`) y ~17 archivos
   del core del planner la referencian — repuntear todo de golpe destabilizaba el módulo. La
   sincronización es automática: `OperatorService` aprovisiona el user (invitado, sin password) y la
   membership Operario al crear/editar un operator; el mismo email en otra empresa reutiliza el mismo
   user. El merge total de columnas queda como deuda mecánica opcional para cuando el planner esté
   estable.
6. Seguridad de ejecución (implementada): con rol operario, `GET /api/me/assignments` fuerza el
   operator vinculado y rechaza `operator_id` ajeno (`OPERATOR_SCOPE_FORBIDDEN`); `show/start/complete`
   validan lo mismo. Roles de gestión conservan la vista completa.
7. Pendiente para el FRONT: selector de cuenta cuando `/api/me` devuelve >1 membership, y mandar
   `X-Company-Id` en cada request (con una sola membership no hace falta — fallback automático).

## Etapa 3 — Infraestructura de autorización + enforcement de licencia (tamaño: M) — ✅ HECHA (14/06/2026)

> Implementado: middleware `permission:<perm>` + mapa central `app/Support/Permissions.php`
> (permiso→roles) aplicado a todos los endpoints de negocio existentes. Contexto con
> **múltiples roles por empresa** (unión de permisos). Licencia ya se chequea en la Etapa 2.
> Matriz y asignaciones inferidas (a confirmar con negocio): [permissions.md](permissions.md).
> Tests: `EndpointPermissionsTest` (31, uno por endpoint+método). Pendiente: CRUD manual de
> sectores/tareas, modelo preventiva/correctiva, y decidir qué hacer con los endpoints
> `/api/planner/*` y de contexto que siguen públicos.

> Decisión: la matriz fina de permisos por rol se define y aplica DESPUÉS. En esta etapa solo se deja
> la infraestructura lista para que aplicarla sea configuración, no arquitectura.

1. Middleware único de autorización: valida token → resuelve cuenta (header) → resuelve rol vía
   membership → chequea licencia vigente y company activa. Expone `CurrentCompany {company, role}` al
   resto de la app.
2. Gates/Policies de Laravel leyendo el rol del `CurrentCompany`, con la matriz como tabla de
   configuración (inicialmente permisiva, salvo lo obvio: solo el dueño de la tarea puede
   completarla, solo roles de gestión tocan members).
3. Middleware de licencia: `license_expires_at` vencida o `status=suspended` → 403 en todo excepto
   lectura mínima para el Owner (mensaje "licencia vencida").
4. Tests de feature del middleware (sin membership → 403, licencia vencida → 403, etc.). Los tests
   por rol llegan cuando se cargue la matriz.

| Acción | Owner | Resp. seguimiento | Supervisor | RRHH | Encargado | Operario |
|---|---|---|---|---|---|---|
| Gestionar miembros/roles | ✔ | – | – | ✔ | – | – |
| Crear/editar plannings | ✔ | ✔ | ✔ | – | ✔ | – |
| Ver métricas | ✔ | ✔ | ✔ | ✔ | ✔ | – |
| Ver sus tareas / completar | – | – | – | – | ✔ | ✔ |

*(borrador a validar con negocio)*

## Etapa 4 — Asignación de roles, activación e invitaciones (tamaño: M) — ✅ CORE HECHO (14/06/2026)

> Implementado: `GET/POST/DELETE /api/members` con cadena de delegación
> (`app/Support/RoleAssignment.php`: owner→seguimiento/supervisor/rrhh/encargado, supervisor→
> rrhh/encargado) + enforcement de cupo de licencia (`MEMBER_QUOTA_EXCEEDED`). `POST /api/auth/activate`
> {token, password} activa la cuenta invitada y la deja logueada. Operarios NO se asignan por acá (van
> por `/api/operators`, rol rrhh). Tests: `MemberAssignmentTest` (9). Detalle: [permissions.md](permissions.md).
>
> **Pendiente de la etapa**: (a) **mailer real** — hoy el token de invitación se devuelve en la
> respuesta y se loguea; falta elegir proveedor (Resend/SES) y enviar el mail de verdad (y al
> conectarlo, **sacar `invitation_token` de la respuesta** de `/members`); (b) reset de password
> (password broker de Laravel); (c) decisión sobre cupo sin definir = ilimitado; (d) **notificación
> por mail al user YA ACTIVO** que es agregado a otra empresa — hoy no se le avisa nada (token null),
> se entera recién en el próximo login al ver la empresa nueva en el selector de cuenta; cuando haya
> mailer, mandarle un aviso "te agregaron a [empresa] como [rol]" (no un link de activación).

### Diseño original (referencia)

1. Configurar mailer (Resend / SES / SMTP del cliente) + plantillas.
2. `POST /api/members` `{email, name, role}`: valida permiso del que invita + cupo
   del rol en la licencia; si el email no existe crea user `invited` (password null); crea membership;
   manda mail de invitación con token. Si el user ya existe (operario de otra cuenta), solo crea la
   membership y notifica.
3. `POST /api/auth/activate` `{token, password}`: setea password, marca `activated_at`.
4. "¿Primera vez? Creá tu contraseña" en el login: `POST /api/auth/request-activation` `{email}` —
   **siempre vía mail con token, nunca setear password directo desde la pantalla** (si no, cualquiera
   que conozca el email se apropia de la cuenta). Respuesta genérica para no revelar si el email existe.
5. Reset de password: password broker estándar de Laravel (`forgot` + `reset`), mismos cuidados.
6. `DELETE`/`PATCH` de members (libera cupo; soft delete de membership ya soportado).

## Etapa 5 — Alta masiva de miembros (tamaño: S, reusa Etapa 4)

> El parseo del CSV/Excel lo hace el FRONT; al backend llega JSON.

1. `POST /api/companies/{id}/members/bulk` con `{members: [{email, name, role}], send_invites: bool}`.
   Validación previa de cupos contra el total del lote; transaccional; respuesta con resultado por
   fila (creado / ya existía / error). `send_invites` elige entre mandar mails ya o activación
   diferida.
2. Límite de tamaño + idempotencia simple (re-mandar el mismo lote no duplica: lo garantiza el unique
   de memberships).

## Etapa 6 — Superadmin y alta de cuentas (dashboard del dueño) (tamaño: M) — ✅ BACKEND HECHO (11/06/2026)

> Implementado (falta solo el front del dashboard): comandos `user:make-superadmin` y
> `company:create`; `POST /api/admin/auth/token` (token dedicado, ability `admin`, expira 1h);
> `GET/POST/PATCH /api/admin/companies` (alta transaccional, listado con uso de cupos,
> renovación/suspensión de licencia); capas `X-Admin-Key` (env opcional), rate limit y log de
> auditoría. Detalle completo: [superadmin-access.md](superadmin-access.md).
> Tests: `AdminAccessTest` (11).

1. `is_superadmin` solo asignable por comando de consola (`php artisan user:make-superadmin`) o seed.
   Ningún endpoint lo escribe.
2. Rutas `/api/admin/*` con middleware `superadmin` + rate limit estricto + log de auditoría:
   - CRUD de companies: nombre, email del owner, cupos por rol, vencimiento de licencia.
   - El alta crea (transacción): company + quotas + user owner invitado + membership Owner + mail.
   - Renovar/extender licencia, suspender cuenta, listar cuentas con uso de cupos.
3. El dashboard del dueño es un front separado (CRUD básico) que consume `/api/admin/*`. Nunca toca
   la DB directo.

## Etapa 7 (opcional) — Login con Google (tamaño: S)

Laravel Socialite, solo Google: el front usa Google Identity Services, manda el ID token a
`POST /api/auth/google`; el back lo verifica, matchea email contra users existentes (incluye
pre-aprovisionados por CSV: quedan activados sin setear password, Google prueba la propiedad del
email) y emite el token Sanctum de siempre. Users sin membership → 403 "pedile acceso a tu admin".

---

## Orden y dependencias

`1 → 2 → 3` son secuenciales (el RBAC necesita el rol del contexto). `4 → 5` secuenciales entre sí
pero pueden arrancar en paralelo con la 3. La 6 necesita 1–4. La 7 es independiente (post-4).

## Riesgos / preguntas abiertas

- Matriz de permisos por rol: se define con negocio más adelante; la Etapa 3 deja la infraestructura
  lista (config permisiva inicial).
- ¿Qué pasa con una company al vencer la licencia? (solo bloqueo, ¿se notifica antes?, ¿se borra data?)
- Mailer: Resend (tier gratis: 3.000/mes) o Amazon SES (~USD 0,10 / 1.000); solo requiere verificar un
  dominio de envío. En local, Mailpit captura los mails sin enviarlos. Definir proveedor antes de la
  Etapa 4.
- Costo de Google login: cero (Socialite es un paquete oficial open source de Laravel; Google OAuth no
  cobra).
- **`phpunit.xml` apunta a la MISMA base que desarrollo (`planner`) y los tests hacen
  `migrate:fresh`: cada corrida de `php artisan test` borra los datos locales.** Configurar una DB
  `planner_test` separada.
- Hay 11 tests que fallan desde antes de este trabajo (assignments/métricas/snapshots, heredados de
  main); verificado corriendo la suite con y sin estos cambios.
