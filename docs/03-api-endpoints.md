# API Frontend — Referencia técnica de endpoints

Documentación derivada del código en `routes/api.php`, controladores, `FormRequest`, recursos JSON y servicios asociados. Convención de URLs: prefijo **`/api`** (según `RouteServiceProvider` / registro de rutas web típico de Laravel).

---

## 1. Introducción

### 1.1 Base URL

- Todas las rutas documentas bajo **`/api`**.  
- Ejemplo absoluto: `https://{host}/api/plannings`.

### 1.2 Autenticación (Sanctum)

- La mayoría de rutas van dentro de `Route::middleware('auth:sanctum')`.
- Tras `POST /api/auth/token`, enviar en cada petición protegida:

```http
Authorization: Bearer {plainTextToken}
Accept: application/json
Content-Type: application/json
```

- Sin token o token inválido: **`401`** con cuerpo `{"message":"Unauthenticated."}` (no usa el sobre `error` descrito más abajo).

### 1.3 Multi-tenant (`company_id`)

- El alcance por empresa **no** se envía en query: se toma de **`users.company_id`** del usuario autenticado.
- Si el usuario no tiene `company_id`, muchos controladores responden **`403`**:

```json
{
  "error": {
    "code": "COMPANY_REQUIRED",
    "message": "Authenticated user has no company assigned."
  }
}
```

### 1.4 Formato de respuestas exitosas

- **Recursos Laravel** (`JsonResource`, `Resource::collection`): envuelven el payload en **`{ "data": ... }`**. Las colecciones paginadas añaden `links` y `meta` estándar de Laravel cuando aplica (p. ej. operadores paginados).
- **Algunos endpoints** no usan `data` en la raíz: autenticación (`token`, `user`), health, ready, errores de importación con `message` + `errors`, credenciales inválidas (`message` sola).

### 1.5 Errores de validación (`422`)

- Para peticiones JSON, `ValidationException` se convierte en (handler `App\Exceptions\Handler::invalidJson`):

```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "The given data was invalid.",
    "details": {
      "campo": ["mensaje de validación"]
    }
  }
}
```

- Los mensajes concretos en `details` provienen de reglas Laravel (`sometimes`, `exists`, etc.) y de validadores `after` en form requests.

### 1.6 Otros errores frecuentes

- **`404`**: modelo no encontrado en tenant (p. ej. planning de otra empresa) → respuesta por defecto de Laravel, p. ej. `{"message":"No query results for model [App\\Models\\Planning] ..."}`. En **FormRequest** con autorización explícita a veces se devuelve el sobre `error` con `code: NOT_FOUND` y mensaje legible (`Planning not found.`, `Assignment not found.`, etc.).
- **`403`**: además de `COMPANY_REQUIRED`, puede ocurrir `AuthorizationException` (mensaje genérico de Laravel según versión/config).
- **`409`**: conflicto de idempotencia en importación de planes (misma `Idempotency-Key` y cuerpo distinto).

### 1.7 Nota sobre otras rutas

- En el mismo archivo de rutas existen **`/api/planner/*`** (validación y previsualización) y contexto **`/api/companies`**, **`/api/locations/*`** (stubs sin Sanctum). No se detallan aquí; este documento cubre el flujo operativo principal de planning / módulos / asignaciones / ejecución / métricas / tareas y los **operadores** necesarios para asignación.

---

## 2. Endpoints por dominio

### 2.1 Auth

#### POST `/api/auth/token`

##### Descripción funcional

Emite un **personal access token** de Sanctum a partir de email y contraseña. Es el primer paso para llamar al resto de la API protegida.

##### Caso de uso real

- Pantalla de login de la SPA: el usuario envía credenciales y guarda el token en memoria segura / almacenamiento acordado con el equipo de seguridad.

##### Request

| Aspecto | Valor |
|--------|--------|
| Método | `POST` |
| URL | `/api/auth/token` |
| Auth | No |
| Headers | `Content-Type: application/json`, `Accept: application/json` |

**Body (JSON):**

```json
{
  "email": "coordinador@empresa-ejemplo.com",
  "password": "clave-segura-2026"
}
```

##### Response OK — `200`

```json
{
  "token_type": "Bearer",
  "token": "1|aBcDeFgHiJkLmNoPqRsTuVwXyZ0123456789abcdefghijklmnopqrstuvwxyz",
  "user": {
    "id": 42,
    "name": "María Coordinadora",
    "email": "coordinador@empresa-ejemplo.com"
  }
}
```

> El objeto `user` **no** incluye `company_id` en esta respuesta; ese valor debe conocerse por datos de usuario en backend/BD o pantallas de administración.

##### Estados HTTP

| Código | Significado |
|--------|-------------|
| `200` | Credenciales correctas; token emitido. |
| `401` | Email o contraseña incorrectos: `{"message":"Invalid credentials."}` |
| `422` | Validación de entrada (`email` / `password`): misma envoltura `error` con `code: VALIDATION_ERROR` y `details` por campo (petición JSON / `Accept: application/json`). |

##### Errores comunes

- Credenciales erróneas → `401`, mensaje fijo en inglés.
- Campos faltantes o email mal formado → `422` con `error.details`.

##### Notas frontend

- Guardar `token` y enviarlo como `Authorization: Bearer …` en rutas Sanctum.
- Tras login, comprobar si el usuario tiene empresa asignada antes de llamar a endpoints multi-tenant (evitar bucles de `COMPANY_REQUIRED`).

---

### 2.2 Health

#### GET `/api/health`

##### Descripción funcional

Comprueba que la API responde; no consulta base de datos ni dependencias.

##### Caso de uso real

- Balancer / monitor / “ping” desde CI.

##### Request

Sin cuerpo. Sin autenticación.

##### Response OK — `200`

```json
{
  "status": "ok",
  "service": "planner-api",
  "version": "v0",
  "timestamp": "2026-04-14T10:15:30Z"
}
```

##### Estados HTTP

| Código | Significado |
|--------|-------------|
| `200` | Servicio arriba. |

##### Errores comunes

- Ninguno esperado salvo fallo de red.

##### Notas frontend

- No usar para comprobar BD; usar `/api/ready`.

---

#### GET `/api/ready`

##### Descripción funcional

Ejecuta comprobaciones de **MySQL**, **MongoDB** y **Redis** (`ReadinessChecker`). No requiere autenticación.

##### Caso de uso real

- Kubernetes readiness probe / despliegue.

##### Request

Sin cuerpo.

##### Response OK — cuerpo común

```json
{
  "status": "ok",
  "service": "planner-api",
  "timestamp": "2026-04-14T10:16:01.234567Z",
  "checks": {
    "mysql": { "status": "ok", "latency_ms": 3, "error": null },
    "mongo": { "status": "ok", "latency_ms": 2, "error": null },
    "redis": { "status": "ok", "latency_ms": 1, "error": null }
  }
}
```

Si algún check falla, `status` pasa a **`degraded`** y HTTP **`503`**.

##### Estados HTTP

| Código | Significado |
|--------|-------------|
| `200` | Todos los checks `ok`. |
| `503` | Al menos un check en `fail`. |

##### Notas frontend

- Distinguir `status: degraded` + `503` para mostrar “modo limitado” o bloquear acciones que dependan de import/historial.

---

### 2.3 Import / Plans

#### POST `/api/plans/import`

##### Descripción funcional

Importa un plan Planner validado contra **JSON Schema v1** (`docs/contracts/plan-import-v1.schema.json`, versión constante `v1` en código). Orquesta idempotencia en Mongo, validación de esquema e importación MySQL vía `ImportPlannerPlanAction`.

##### Caso de uso real

- Tras exportar o construir un JSON de plan en el Planner, enviarlo al backend para crear `work_plan`, ítems, ubicaciones/áreas y tareas asociadas.

##### Request

| Aspecto | Valor |
|--------|--------|
| Método | `POST` |
| URL | `/api/plans/import` |
| Auth | **Sí** (Sanctum) |
| Headers obligatorios | `Idempotency-Key: {valor-único-por-intento}` (no vacío). `Content-Type: application/json` |

**Body:** objeto JSON raíz. Mínimo exigido por esquema: `companyName` (no vacío) y `sectors` (array ≥ 1 con `name`, `subsectors` con `name` y `tasks`). Ejemplo mínimo coherente:

```json
{
  "companyName": "Limpiezas Norte S.L.",
  "sectors": [
    {
      "name": "Planta Barcelona",
      "subsectors": [
        {
          "name": "Zona producción",
          "tasks": [
            { "task_name": "Barrido muelle de carga" },
            { "task_name": "Limpieza cabinas" }
          ]
        }
      ]
    }
  ]
}
```

Para importación operativa, cada tarea debe poder normalizarse a filas con **`task_name`**, **`location_name`** y **`area_name`** no vacíos; si no hay ítems importables tras el filtrado, se devuelve error dedicado.

##### Response OK — `201`

```json
{
  "data": {
    "work_plan_id": 501,
    "source_ingestion_id": "01JQXYZ1234567890ABCDEFGH",
    "company_id": 7,
    "imported_items_count": 2,
    "skipped_items_count": 0,
    "schema_version": "v1"
  }
}
```

##### Replays idempotentes

- Misma `Idempotency-Key` y **mismo cuerpo** (mismo SHA-256): se devuelve el cuerpo almacenado; si el resultado original fue `201`, el replay usa **`200`** con el mismo JSON.
- Misma clave y **cuerpo distinto**: **`409`** con `errors` conteniendo `IDEMPOTENCY_CONFLICT`.

##### Estados HTTP

| Código | Significado |
|--------|-------------|
| `200` | Replay idempotente de una importación exitosa previa. |
| `201` | Primera importación exitosa con esta clave y cuerpo. |
| `400` | Falta `Idempotency-Key`. |
| `401` | No autenticado. |
| `409` | Conflicto de idempotencia. |
| `422` | Fallo de esquema JSON, `companyName` vacío tras validación de negocio, o sin ítems importables. |

##### Errores comunes (ejemplos reales de cuerpo)

**Falta idempotency (400):**

```json
{
  "message": "Idempotency-Key header is required.",
  "errors": [
    {
      "code": "MISSING_IDEMPOTENCY_KEY",
      "message": "Send a non-empty Idempotency-Key header."
    }
  ]
}
```

**Validación JSON Schema (422):**

```json
{
  "message": "JSON Schema validation failed.",
  "schema_version": "v1",
  "errors": [
    {
      "path": "/sectors",
      "message": "must NOT have fewer than 1 items",
      "keyword": "minItems"
    }
  ]
}
```

**Sin ítems importables (422):**

```json
{
  "message": "No importable plan items after normalization.",
  "schema_version": "v1",
  "errors": [
    {
      "path": "sectors",
      "message": "...",
      "keyword": "NO_IMPORTABLE_ITEMS",
      "skipped_items_count": 12
    }
  ]
}
```

##### Notas frontend

- Generar `Idempotency-Key` único por intento de usuario (ULID/UUID); reintentos de red deben **reutilizar** la misma clave y el mismo body.
- Los errores de import **no** siguen el sobre `{ "error": { ... } }`; usan `message` + `errors` / `schema_version`.
- Tras éxito, usar `work_plan_id` / `company_id` para trazabilidad; el catálogo `GET /api/tasks` se alimenta de `plan_items` de la empresa del usuario.

---

### 2.4 Planning

#### GET `/api/plannings`

##### Descripción funcional

Lista todos los plannings de la empresa del usuario, con relaciones `operator` y `creator` cargadas, orden descendente por `date_from` e `id`.

##### Caso de uso real

- Vista “Mis planificaciones” o selector de planning activo.

##### Request

`GET /api/plannings`  
Headers: `Authorization`, `Accept: application/json`. Sin query obligatorio.

##### Response OK — `200`

```json
{
  "data": [
    {
      "id": 100,
      "company_id": 7,
      "name": "Semana 14–20 abril",
      "date_from": "2026-04-14",
      "date_to": "2026-04-20",
      "status": "draft",
      "operator_id": 5,
      "created_by": 42,
      "created_at": "2026-04-10T08:00:00+00:00",
      "updated_at": "2026-04-10T08:05:00+00:00",
      "deleted_at": null
    }
  ]
}
```

El servicio carga `operator` y `creator` en memoria, pero **`PlanningResource::toArray` solo expone campos planos** (incluidos `operator_id` y `created_by`); no hay objetos anidados de operador o creador en el JSON.

##### Estados HTTP

| Código | Significado |
|--------|-------------|
| `200` | Listado OK. |
| `403` | `COMPANY_REQUIRED`. |
| `401` | No autenticado. |

##### Notas frontend

- Usar `id` para navegar a detalle / `full`.
- `status` por defecto al crear es `draft` (servicio).

---

#### POST `/api/plannings`

##### Descripción funcional

Crea un planning para `company_id` del usuario.

##### Caso de uso real

- Asistente “Nueva semana de trabajo” con rango de fechas.

##### Request

**Body:**

```json
{
  "name": "Semana 14–20 abril",
  "date_from": "2026-04-14",
  "date_to": "2026-04-20",
  "status": "draft",
  "operator_id": 5
}
```

- `name`, `status`, `operator_id` opcionales (`operator_id` nullable; si se envía debe existir operador **activo** de la misma empresa).

##### Response OK — `201`

```json
{
  "data": {
    "id": 100,
    "company_id": 7,
    "name": "Semana 14–20 abril",
    "date_from": "2026-04-14",
    "date_to": "2026-04-20",
    "status": "draft",
    "operator_id": 5,
    "created_by": 42,
    "created_at": "2026-04-10T08:00:00+00:00",
    "updated_at": "2026-04-10T08:00:00+00:00",
    "deleted_at": null
  }
}
```

##### Estados HTTP

`201`, `401`, `403`, `422`.

##### Errores comunes

- `date_to` anterior a `date_from` → `422`.
- `operator_id` de otra empresa o inactivo → `422` (`exists`).

##### Notas frontend

- Tras crear, encadenar `assign-operator` o crear `work-modules` según flujo.

---

#### GET `/api/plannings/{id}`

##### Descripción funcional

Obtiene un planning concreto si pertenece al tenant.

##### Caso de uso real

- Cabecera de pantalla de detalle / edición.

##### Request

`GET /api/plannings/100`

##### Response OK — `200`

Misma forma que un elemento de la lista (`data` objeto único con campos de `PlanningResource`).

##### Estados HTTP

`200`, `401`, `403`, `404` (no existe o no es de la empresa).

---

#### GET `/api/plannings/{id}/full`

##### Descripción funcional

Devuelve el **árbol operativo** del planning: fechas, operador a nivel planning (objeto anidado) y `work_modules` con `assignments` resumidas. Los datos pasan por `PlanningSnapshotMapper` (misma forma que snapshot Mongo).

##### Caso de uso real

- Vista semanal tipo calendario con módulos y estado de cada asignación.

##### Request

`GET /api/plannings/100/full`

##### Response OK — `200` (ejemplo realista)

```json
{
  "data": {
    "id": 100,
    "date_from": "2026-04-14",
    "date_to": "2026-04-20",
    "operator": {
      "id": 5,
      "company_id": 7,
      "name": "Carlos Operario",
      "email": "carlos@empresa-ejemplo.com",
      "dni": "12345678A",
      "phone": "+34 600 000 000",
      "status": "active",
      "created_at": "2026-01-15T10:00:00+00:00",
      "updated_at": "2026-01-15T10:00:00+00:00"
    },
    "work_modules": [
      {
        "id": 200,
        "scheduled_date": "2026-04-15",
        "duration_hours": 4,
        "assignments": [
          {
            "id": 9001,
            "task_id": 88,
            "operator_id": 5,
            "status": "in_progress",
            "started_at": "2026-04-15T07:05:00+00:00",
            "completed_at": null
          }
        ]
      }
    ]
  }
}
```

##### Estados HTTP

| Código | Significado |
|--------|-------------|
| `200` | OK. |
| `422` | Inconsistencias en el grafo (p. ej. asignación sin operador, fecha de asignación distinta al módulo) detectadas en `PlanningService::assertPlanningGraphConsistent` → `VALIDATION_ERROR` con `details.planning`. |
| `404` / `403` | Como en otros endpoints de planning. |

##### Errores comunes

- Datos corruptos o migración incompleta → `422` con mensajes en `details` bajo clave `planning`.

##### Notas frontend

- **`task_id` aquí** es el ID persistido en **`assignments.task_id`** (tabla **`tasks`**), no el `id` del catálogo `GET /api/tasks` (que expone **`sub_tasks.id`**).
- Para mostrar nombre de tarea, resolver `task_id` contra modelo de tareas o cache del cliente.
- Estados de ejecución: `pending`, `in_progress`, `completed` (`Assignment`).

---

#### PUT `/api/plannings/{id}`

##### Descripción funcional

Actualiza campos permitidos del planning. Autorización: debe existir para la empresa del usuario.

##### Caso de uso real

- Renombrar planning, ajustar fechas o reasignar operador por defecto a nivel planning.

##### Request

**Body (todos opcionales salvo que envíes al menos uno):**

```json
{
  "name": "Semana 14–20 abril (ajustada)",
  "date_from": "2026-04-14",
  "date_to": "2026-04-21",
  "status": "published",
  "operator_id": 6
}
```

Reglas `after`: si se combinan `date_from` y `date_to`, `date_to` no puede ser anterior a `date_from`.

##### Response OK — `200`

Objeto `data` con el recurso planning actualizado.

##### Estados HTTP

`200`, `401`, `403`, `404` (planning no en tenant), `422`.

---

#### DELETE `/api/plannings/{id}`

##### Descripción funcional

Soft-delete del planning (modelo usa `SoftDeletes`).

##### Caso de uso real

- Archivar o eliminar una planificación errónea.

##### Request

`DELETE /api/plannings/100`

##### Response OK — `204`

Sin cuerpo.

##### Estados HTTP

`204`, `401`, `403`, `404`.

##### Notas frontend

- Tras borrar, no esperar el recurso en `GET` (soft delete; según consultas globales puede seguir existiendo en BD).

---

#### POST `/api/plannings/{id}/duplicate`

##### Descripción funcional

Clona el planning con sus módulos y asignaciones, mapeando fechas al nuevo rango `[date_from, date_to]`. Guarda snapshot del nuevo planning en Mongo.

##### Caso de uso real

- “Copiar semana anterior a la próxima semana”.

##### Request

```json
{
  "date_from": "2026-04-21",
  "date_to": "2026-04-27"
}
```

##### Response OK — `201`

Recurso `data` del **nuevo** planning (como `PlanningResource`).

##### Estados HTTP

`201`, `401`, `403`, `404`, `422`.

##### Errores comunes

- Planning origen no pertenece al tenant → `404` con sobre `error`.

##### Notas frontend

- El nombre del clon añade sufijo `" (copy)"` si el original tenía nombre no vacío (`PlanningService::duplicatePlanningName`).

---

#### POST `/api/plannings/{id}/assign-operator`

##### Descripción funcional

Asigna un **operador activo** de la empresa al campo `operator_id` del planning.

##### Caso de uso real

- Tras crear planning, fijar responsable principal antes de crear módulos (permite que `POST .../work-modules/.../assignments` herede `operator_id` del planning si no se envía en body).

##### Request

```json
{
  "operator_id": 5
}
```

##### Response OK — `200`

`data` con planning actualizado (`operator_id` coherente).

##### Estados HTTP

`200`, `401`, `403`, `404`, `422`.

##### Errores comunes

- Operador inactivo o de otra empresa → `422` en `operator_id`.

##### Notas frontend

- Mantener lista de operadores vía `GET /api/operators` (misma API, Sanctum).

---

#### Operadores (soporte directo del flujo de planning)

Los siguientes endpoints están en `routes/api.php` y son los que alimentan pickers de `operator_id`.

##### GET `/api/operators`

**Query opcionales:** `status` (`active` \| `inactive` \| `all`), `search`, `page`, `per_page` (1–100).

**Response `200`:** colección paginada en `data` (y `links` / `meta` si hay paginación).

```json
{
  "data": [
    {
      "id": 5,
      "company_id": 7,
      "name": "Carlos Operario",
      "email": "carlos@empresa-ejemplo.com",
      "dni": "12345678A",
      "phone": "+34 600 000 000",
      "status": "active",
      "created_at": "2026-01-15T10:00:00+00:00",
      "updated_at": "2026-01-15T10:00:00+00:00"
    }
  ],
  "links": { "first": "...", "last": "..." },
  "meta": { "current_page": 1, "per_page": 15, "total": 1 }
}
```

##### POST `/api/operators`

**Body ejemplo:**

```json
{
  "name": "Ana López",
  "email": "ana.lopez@empresa-ejemplo.com",
  "dni": "87654321B",
  "phone": "+34 611 111 111",
  "status": "active"
}
```

**Response `201`:** un `data` con `OperatorResource`.

##### PUT `/api/operators/{operator}`

Body parcial con mismas reglas (`sometimes` + `required` cuando el campo está presente).

**Response `200`:** `data` actualizado.

##### DELETE `/api/operators/{operator}`

**Response `204`:** sin cuerpo.

**Errores comunes (todos):** `403` `COMPANY_REQUIRED`, `401`, `422` validación / email duplicado.

---

### 2.5 Work modules

#### POST `/api/plannings/{planning}/work-modules`

##### Descripción funcional

Crea un módulo de trabajo **ligado al planning**, con `operator_id` inicial `null` y `position` 0.

##### Caso de uso real

- Añadir bloque de 4 u 8 horas en un día concreto de la semana planificada.

##### Request

```json
{
  "scheduled_date": "2026-04-15",
  "duration_hours": 4
}
```

`duration_hours` solo admite **`4`** o **`8`** (`WorkModule::DURATION_*`).  
Validación contextual: `scheduled_date` debe estar entre `date_from` y `date_to` del planning.

##### Response OK — `201`

```json
{
  "data": {
    "id": 200,
    "company_id": 7,
    "planning_id": 100,
    "scheduled_date": "2026-04-15",
    "duration_hours": 4,
    "operator_id": null,
    "position": 0,
    "operator": null,
    "created_at": "2026-04-10T09:00:00+00:00",
    "updated_at": "2026-04-10T09:00:00+00:00"
  }
}
```

##### Estados HTTP

`201`, `401`, `403`, `404`, `422`.

##### Errores comunes

- Fecha fuera del planning → `422` en `scheduled_date` con mensaje explícito sobre el rango.

##### Notas frontend

- Tras crear, usar `id` para `POST /api/work-modules/{id}/assignments`.

---

#### POST `/api/work-modules/{id}/assignments`

##### Descripción funcional

Crea una **asignación** ligada al módulo: copia `scheduled_date` del módulo, resuelve `task_id` del catálogo (**sub_task**) al `tasks.id` padre y persiste `assignments.task_id` como tarea padre. Actualiza snapshot de planning en Mongo si aplica.

##### Caso de uso real

- Desde catálogo de tareas (`GET /api/tasks`), arrastrar una tarea a un módulo del día.

##### Request

```json
{
  "task_id": 3001,
  "operator_id": 5
}
```

- `task_id`: debe existir en **`sub_tasks`**, estar en catálogo vinculado a `plan_items` de la empresa (regla `exists` del FormRequest).
- `operator_id`: **obligatorio** en validación; si el planning del módulo tiene `operator_id`, el request puede omitirlo y el backend lo rellena en `prepareForValidation` **solo** si el planning tiene operador.

##### Response OK — `201`

```json
{
  "data": {
    "id": 9001,
    "company_id": 7,
    "work_module_id": 200,
    "task_id": 88,
    "scheduled_date": "2026-04-15",
    "operator_id": 5,
    "created_at": "2026-04-10T09:10:00+00:00",
    "updated_at": "2026-04-10T09:10:00+00:00"
  }
}
```

> `task_id` en la respuesta es el **ID de tarea padre** en tabla `tasks`, no el `task_id` enviado (sub_task) del body.

##### Estados HTTP

`201`, `401`, `403`, `404` (módulo no del tenant), `422`.

##### Errores comunes

- Subtarea sin tarea padre asociada → `422` (`AssignmentService`): *"The selected catalog task is not linked to an assignable task."*
- Duplicado misma tarea padre + fecha → *"This task is already assigned for this work module date."*
- Sin operador en planning y sin `operator_id` en body → *"An operator is required..."*

##### Notas frontend

- En UI de catálogo, usar **`id` de `GET /api/tasks`** como `task_id` de este POST.
- En UI que lea `GET .../full`, mostrar nombres resolviendo el **`task_id` padre** devuelto en asignaciones.

---

#### GET `/api/work-modules`

Lista módulos de la empresa con filtros opcionales: `scheduled_date`, `date_from`+`date_to`, `operator_id`.

**Response `200`:** colección `data` de `WorkModuleResource`.

---

#### POST `/api/work-modules`

Crea módulo; puede incluir `planning_id` opcional y `operator_id` opcional (`StoreWorkModuleRequest`).

**Body ejemplo:**

```json
{
  "scheduled_date": "2026-04-16",
  "duration_hours": 8,
  "operator_id": 5,
  "planning_id": 100,
  "position": 1
}
```

**Response `201`:** `data` recurso módulo.

---

#### PATCH `/api/work-modules/{work_module}`

Actualiza `operator_id`, `position`, `planning_id` (`UpdateWorkModuleRequest`). No permite cambiar `duration_hours` si ya hay asignaciones (`422` desde servicio).

**Response `200`:** `data`.

---

#### DELETE `/api/work-modules/{work_module}`

Elimina el módulo (soft delete) y pone `work_module_id = null` en asignaciones hijas en una transacción.

**Response `204`:** sin cuerpo.

---

### 2.6 Assignments

#### GET `/api/me/assignments`

##### Descripción funcional

Lista asignaciones del **día** indicado (o del día actual en zona del servidor si no se pasa `date`), opcionalmente filtradas por `operator_id`.

##### Caso de uso real

- App del operario: “mis tareas de hoy”.

##### Request

`GET /api/me/assignments?date=2026-04-15&operator_id=5`

| Query | Descripción |
|-------|-------------|
| `date` | opcional, `Y-m-d`; por defecto `now()->toDateString()` |
| `operator_id` | opcional; debe existir en `operators` de la empresa |

##### Response OK — `200`

```json
{
  "data": [
    {
      "id": 9001,
      "scheduled_date": "2026-04-15",
      "status": "pending",
      "task_name": "Barrido muelle de carga",
      "location_name": null,
      "area_name": null,
      "description": "Incluir esquinas y paso de personal.",
      "estimated_time": null
    }
  ],
  "meta": {
    "total": 1
  }
}
```

##### Estados HTTP

`200`, `401`, `403`, `422` (operador inválido).

##### Notas frontend

- `location_name` / `area_name` / `estimated_time` están a **`null`** en el payload actual del controlador.
- `task_name` y `description` vienen de la relación `task` (modelo `Task`).

---

#### GET `/api/assignments/{id}`

##### Descripción funcional

Detalle de una asignación de la empresa.

##### Response OK — `200`

```json
{
  "data": {
    "id": 9001,
    "scheduled_date": "2026-04-15",
    "status": "pending",
    "task_name": "Barrido muelle de carga",
    "location_name": null,
    "area_name": null,
    "description": "Incluir esquinas y paso de personal.",
    "estimated_time": null,
    "started_at": null,
    "completed_at": null,
    "observations": null
  }
}
```

##### Estados HTTP

`200`, `401`, `403`, `404` (no existe para la empresa).

---

#### POST `/api/assignments/bulk`

##### Descripción funcional

Sincroniza asignaciones en un rango de fechas: crea, actualiza (`id` presente), elimina en soft-delete las que queden fuera del conjunto enviado para ese rango. Luego intenta actualizar snapshots de planning afectados.

##### Caso de uso real

- Guardar vista tipo grilla semanal de asignaciones en un solo commit.

##### Request

```json
{
  "date_from": "2026-04-14",
  "date_to": "2026-04-20",
  "assignments": [
    {
      "id": 9001,
      "task_id": 88,
      "scheduled_date": "2026-04-15",
      "operator_id": 5,
      "work_module_id": 200
    },
    {
      "task_id": 89,
      "scheduled_date": "2026-04-16",
      "operator_id": 6,
      "work_module_id": null
    }
  ]
}
```

Reglas importantes:

- Cada fila: `task_id`, `scheduled_date`, `operator_id` requeridos; `work_module_id` opcional.
- `task_id` debe existir en tabla **`tasks`** (no en `sub_tasks`).
- Si `work_module_id` está presente, la fecha del módulo y el rango del planning enlazado deben ser coherentes con `scheduled_date` (validación en `AssignmentBulkService`).
- Con `id`: el `task_id` y `scheduled_date` del payload deben coincidir con los del registro existente; si no, error de negocio en transacción.

##### Response OK — `200`

```json
{
  "data": {
    "processed": 2,
    "created": 1,
    "updated": 1,
    "deleted": 0
  }
}
```

##### Estados HTTP

`200`, `401`, `403`, `422`.

##### Errores comunes

- `task_id` del catálogo `GET /api/tasks` (sub_task) usado aquí sin ser ID de `tasks` → `422` *"Invalid or inactive task."*
- Operador de otra empresa → *"Invalid, inactive, or foreign operator for this company."*
- `work_module_id` con fecha distinta a `scheduled_date` → mensaje dedicado en `details`.

##### Notas frontend

- **Crítico:** `GET /api/tasks` devuelve IDs de **`sub_tasks`**; este bulk espera IDs de **`tasks`**. Para la vista planner que parte del catálogo de subtareas, el cliente debe resolver el padre (o usar solo el flujo `POST .../work-modules/.../assignments` que acepta sub_task).
- Tras bulk, refrescar `GET .../full` si la UI depende del snapshot.

---

#### POST `/api/assignments/{id}/move`

##### Descripción funcional

Cambia `work_module_id` de una asignación existente, con reglas estrictas de mismo planning y misma fecha calendario que el módulo destino. Regenera snapshots de planning antiguo/nuevo si aplica.

##### Caso de uso real

- Reorganizar una tarea entre franjas horarias (módulos) del **mismo** día y planning.

##### Request

```json
{
  "work_module_id": 201
}
```

##### Response OK — `200`

```json
{
  "data": {
    "id": 9001,
    "work_module_id": 201,
    "operator_id": 5
  }
}
```

##### Estados HTTP

`200`, `401`, `403`, `404`, `422`.

##### Errores comunes (validación `after`)

- Asignación sin módulo previo → *"The assignment must belong to a work module before it can be moved."*
- Módulos de distinto `planning_id` → *"Source and target work modules must belong to the same planning."*
- Fecha del módulo destino ≠ `scheduled_date` de la asignación → *"The target work module scheduled date must match the assignment scheduled date."*

##### Notas frontend

- No usar para “mover a otro día”; crear/ajustar asignación o usar bulk con rango adecuado.

---

#### DELETE `/api/assignments/{id}`

Soft-delete de la asignación de la empresa.

**Response `204`:** sin cuerpo.

**Errores:** `404` si no pertenece al tenant o ya borrada.

---

### 2.7 Execution

#### POST `/api/assignments/{id}/start`

##### Descripción funcional

Pasa la asignación de `pending` a `in_progress` y fija `started_at` a `now()`.

##### Caso de uso real

- Botón “Empezar tarea” en app de campo.

##### Request

Sin body obligatorio.

##### Response OK — `200`

```json
{
  "data": {
    "id": 9001,
    "status": "in_progress",
    "started_at": "2026-04-15T07:05:12+00:00",
    "completed_at": null
  }
}
```

##### Estados HTTP

`200`, `401`, `403`, `404`, `422`.

##### Errores comunes

- Estado distinto de `pending` → `422` en `details.status`: *"The assignment can only be started when it is pending."*

##### Notas frontend

- Deshabilitar “Iniciar” si `status !== 'pending'`.

---

#### POST `/api/assignments/{id}/complete`

##### Descripción funcional

Pasa de `in_progress` a `completed` y fija `completed_at`.

##### Response OK — `200`

```json
{
  "data": {
    "id": 9001,
    "status": "completed",
    "started_at": "2026-04-15T07:05:12+00:00",
    "completed_at": "2026-04-15T08:42:00+00:00"
  }
}
```

##### Errores comunes

- No está en `in_progress` → `422`: *"The assignment can only be completed when it is in progress."*

##### Notas frontend

- Flujo lineal esperado: **start → complete**. No hay endpoint de “pausa” en código actual.

---

### 2.8 Metrics

#### GET `/api/metrics/planning`

##### Descripción funcional

Agrega métricas de asignaciones y módulos con operador en el rango `[date_from, date_to]` para la empresa del usuario.

##### Caso de uso real

- Dashboard de supervisión semanal.

##### Request

`GET /api/metrics/planning?date_from=2026-04-14&date_to=2026-04-20`

Ambos query params **requeridos**, formato fecha válido.

##### Response OK — `200`

```json
{
  "data": {
    "total_assignments": 48,
    "completed_assignments": 31,
    "completion_rate": 0.6458333333333334,
    "assigned_modules": 12,
    "unassigned_modules": 3
  }
}
```

##### Estados HTTP

`200`, `401`, `403`, `422` (fechas faltantes o inválidas).

##### Notas frontend

- `completion_rate` es un **float** (cociente completadas / total); formatear en UI como porcentaje según reglas de negocio (redondeo).

---

### 2.9 Tasks (catálogo)

#### GET `/api/tasks`

##### Descripción funcional

Devuelve tareas de catálogo derivadas de **`sub_tasks`** presentes en `plan_items` de planes (`work_plans`) de la empresa del usuario. Cada fila incluye sector/subsector agregados desde ubicación/área.

##### Caso de uso real

- Selector de tareas al crear asignaciones sobre un módulo (`POST .../work-modules/{id}/assignments`).

##### Request

Queries opcionales: `search`, `sector`, `subsector`, `rubro` (filtros `like` / `having` según implementación).

Ejemplo:  
`GET /api/tasks?search=barrido&sector=Planta`

##### Response OK — `200`

```json
{
  "data": [
    {
      "id": 3001,
      "name": "Barrido muelle de carga",
      "rubro": "",
      "sector": "Planta Barcelona",
      "subsector": "Zona producción",
      "frecuencia": 0,
      "tiempoPorVez": 0
    }
  ]
}
```

> `rubro`, `frecuencia` y `tiempoPorVez` provienen de la consulta actual (`rubro` como cadena vacía y ceros en frecuencia/tiempo salvo que cambie la implementación).

##### Estados HTTP

`200`, `401`, `403`.

##### Notas frontend

- El campo **`id` es `sub_tasks.id`**: usarlo como **`task_id`** al crear asignación vía **work module**.
- No reutilizar ese mismo `id` como `task_id` en **`POST /api/assignments/bulk`** sin mapear al padre en `tasks`.

---

## 3. Resumen rápido de estados de asignación

| Valor | Uso |
|-------|-----|
| `pending` | Creada; se puede `start`. |
| `in_progress` | En curso; se puede `complete`. |
| `completed` | Finalizada; no start/complete. |

---

## 4. Checklist integración frontend

1. Login → guardar token Sanctum.  
2. Comprobar `company_id` del usuario (fuera de este contrato si no se expone).  
3. Planning: listar → crear → `assign-operator` → `work-modules` → `assignments` con IDs de `GET /tasks`.  
4. Vista rica: `GET .../full`; atención al **`task_id` padre** en asignaciones.  
5. Ejecución: `start` / `complete` con manejo de `422` por transición.  
6. Sincronización masiva de grilla: bulk con **`tasks.id`**, no sub_task.  
7. Importación: siempre `Idempotency-Key` + manejo de `409` / `422` con forma distinta al sobre `error`.

---

Fin del documento.
