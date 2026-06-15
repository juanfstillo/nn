# QA — comandos y datos de prueba

Comandos de Artisan para preparar entornos de prueba. Viven en
`app/Console/Commands/` y se corren dentro del contenedor `app`:

```bash
docker compose exec app php artisan <comando>
```

> **Importante — separación de datos.** Estos comandos generan datos de **mockup / QA**, NO de
> producción. Están aparte de los seeders de `database/seeders/` (que corren con `db:seed` y son
> datos baseline). **Nunca** se cuelgan del `db:seed` por defecto: hay que invocarlos a mano. Esto
> evita que data de prueba (usuarios con password conocido, etc.) llegue a producción.

---

## `demo:roles` — empresa demo con un usuario por rol

Genera una empresa **"DEMO — Roles QA"** aparte (no toca la data existente) con licencia activa,
cupos cargados, un usuario por rol, nómina de operarios y un plan con tareas para hoy. Sirve para
probar a mano qué puede hacer cada rol (los guards de permisos).

```bash
docker compose exec app php artisan demo:roles          # crea / recrea la demo (idempotente)
docker compose exec app php artisan demo:roles --clear  # borra SOLO la demo, deja lo demás intacto
```

### Usuarios (password de todos: `password`)

| Email | Rol | Qué puede hacer |
|---|---|---|
| `dev@demo.test` | **TODOS** | **Acceso total dentro de la empresa** (unión de los 6 roles). Para testear todo el flujo sin cambiar de usuario. |
| `owner@demo.test` | owner | Ve todo + asigna roles (`POST /members`). No edita ni ejecuta. |
| `seguimiento@demo.test` | seguimiento | Ve plan/operarios/tareas + métricas + import. |
| `supervisor@demo.test` | supervisor | Ve + asigna rrhh/encargado (`POST /members`). |
| `rrhh@demo.test` | rrhh | Gestiona la nómina de operarios (`/api/operators`). |
| `encargado@demo.test` | encargado | Crea/edita plannings, módulos y asignaciones. |
| `operario@demo.test` | operario | Ve SUS tareas (`/me/assignments`) y las start/complete. |

**Para QA/dev que necesita probar TODO** (agregar, sacar, asignar, ejecutar): usar
`dev@demo.test`. Tiene los 6 roles en la empresa, así que por la **unión de permisos** accede a
todo (los 11 permisos) y se comporta como un usuario normal — no es superadmin global ni necesita
configuración extra. (Ningún rol de negocio *individual* hace todo: están repartidos a propósito —
encargado planifica, rrhh la nómina, owner/supervisor asignan roles, operario ejecuta.)

La nómina incluye dos operarios extra **sin password** (invitados, no activados): no loguean hasta
activarse. Los que entran son los de la tabla (incluido `dev`).

### Cómo ingresar

1. **Frontend**: abrí http://localhost:5173 y logueate con cualquier email de arriba + `password`.
2. **API directa** (Postman/curl): `POST /api/auth/token` `{email, password}` → token Bearer.

**No hace falta el header `X-Company-Id`**: cada usuario demo tiene un solo rol en una sola empresa,
así que el backend resuelve la empresa solo. Ese header sólo importa para usuarios que pertenecen a
varias cuentas (no es el caso de la demo).

> El frontend es previo al trabajo de roles: por la UI se loguea y ve lo que ya renderiza, pero
> pantallas nuevas (asignar miembros, etc.) todavía no existen ahí. Para probar los flujos nuevos a
> fondo, usar Postman/curl contra http://localhost:8088.

---

## Comandos operativos (útiles para armar escenarios de QA)

No son "de QA" en sí, pero sirven para preparar cuentas y el superadmin. Detalle completo en
[../superadmin-access.md](../superadmin-access.md).

### `user:make-superadmin` — crear el dueño de la plataforma (Marco)

```bash
docker compose exec app php artisan user:make-superadmin marco@check.test --create --password=marco1234
```

Única forma de otorgar el flag `is_superadmin` (ningún endpoint lo hace). Necesario para probar
`/api/admin/*`.

### `company:create` — dar de alta una cuenta cliente

```bash
docker compose exec app php artisan company:create "Teatro Colón" \
  --owner=owner@teatrocolon.com --expires=2027-06-30 \
  --quota=operario:20 --quota=supervisor:2
```

Crea company + licencia + cupos por rol + owner invitado (misma lógica que `POST /api/admin/companies`).

---

## Volver a la data baseline

- `demo:roles --clear` borra sólo la demo.
- La data baseline es la de los seeders: `docker compose exec app php artisan db:seed`
  (`RoleSeeder`, `PlannerImportBaselineSeeder`, `ApiAccessUserSeeder` → Default Company +
  `planner-api@example.test`).

## ⚠️ La suite de tests borra la DB de desarrollo

`phpunit.xml` apunta a la **misma base** que desarrollo (`planner`) y los tests hacen `migrate:fresh`.
Correr `php artisan test` **borra todos los datos locales** (incluida la demo y cualquier usuario
creado a mano). Para recuperar el entorno de prueba, volvé a correr `demo:roles`. (Pendiente de
backlog: configurar una DB `planner_test` separada.)

```bash
docker compose exec app php artisan test            # OJO: borra la data local
docker compose exec app php artisan demo:roles      # recuperás la demo
```
