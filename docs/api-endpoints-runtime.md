# API runtime — referencia para frontend

Documentación alineada con la API Laravel 10 (`routes/api.php`) y el modelo operativo actual: **`sub_task_id`** como unidad canónica de asignación; **`task_id`** en assignments como **tarea padre** (`tasks.id`, denormalizada / agregación).

**Autenticación:** salvo rutas públicas indicadas, todas las rutas bajo `Route::middleware('auth:sanctum')` requieren cabecera `Authorization: Bearer {token}` emitido por `POST /api/auth/token`.

**Ámbito multi-tenant:** el usuario autenticado debe tener `company_id`; la mayoría de listados y mutaciones filtran por esa compañía.

---

## Modelo conceptual (obligatorio leer primero)

### 1. `task_id` (padre) vs `sub_task_id` (operativo)

| Campo | Tabla / significado | Uso en frontend |
|--------|---------------------|-----------------|
| **`sub_task_id`** | `sub_tasks.id` | Unidad **operativa** colocable en el calendario (“Tetris”). Es la que **no puede duplicarse** el mismo día calendario para la misma compañía al crear asignaciones manuales. |
| **`task_id`** (en `assignments`) | `tasks.id` | **Tarea padre** asociada a la subtarea; se guarda para compatibilidad, reporting y enlaces al modelo “tarea” agregada. **No** uses este id como selector del catálogo al arrastrar ítems del catálogo a un módulo. |

El catálogo **`GET /api/tasks`** devuelve objetos cuyo **`id` es `sub_tasks.id`**. Ese valor es el que debe enviarse en el cuerpo como **`task_id`** en `POST /api/work-modules/{id}/assignments` (nombre de campo histórico; semánticamente es **subtarea**).

### 2. Por qué el duplicado se controla a nivel subtarea

Varias subtareas pueden compartir el mismo `task_id` (padre). Si el duplicado se midiera solo por padre, solo cabría **una** asignación por día para todo el grupo. El negocio exige varias filas operativas el mismo día; por eso la regla de negocio y la unicidad relevante para altas manuales pivotan sobre **`company_id` + `sub_task_id` + `scheduled_date`** (filas activas).

### 3. Ciclo de vida de `status` en assignments

Valores: `pending` → `in_progress` → `completed`.

- Tras crear una asignación manual, el estado por defecto es **`pending`** (no siempre viene en el JSON de creación; en BD es el default).
- **`POST /assignments/{id}/start`:** solo desde `pending`. Pasa a `in_progress` y rellena `started_at`.
- **`POST /assignments/{id}/complete`:** solo desde `in_progress`. Pasa a `completed` y rellena `completed_at`.

### 4. Grafo planning → work modules → assignments

- Un **planning** (`plannings`) tiene rango `date_from` / `date_to`, un **`operator_id`** opcional a nivel planning (planificador principal) y **work modules** (`work_modules`) por fechas dentro del planning.
- Cada **work module** es un “slot” de día (`scheduled_date`) con `duration_hours` (p. ej. 4 u 8) y opcionalmente `operator_id` a nivel módulo (hoy el alta vía `POST /plannings/{id}/work-modules` fija `operator_id` del módulo en `null`; el campo existe en esquema y en **`GET /plannings/{id}/full`**).
- Las **assignments** enlazan `work_module_id`, `scheduled_date` (debe coincidir con el módulo), `operator_id`, `sub_task_id`, `task_id` (padre), y estado de ejecución.

---

## Convenciones de error y JSON

### 401 — No autenticado (Sanctum)

Sin token o token inválido (rutas protegidas), típico:

```json
{
  "message": "Unauthenticated."
}
```

### 403 — Compañía requerida u otros

Cuando el usuario no tiene `company_id` asignado:

```json
{
  "error": {
    "code": "COMPANY_REQUIRED",
    "message": "Authenticated user has no company assigned."
  }
}
```

### 404 — Recurso fuera de alcance o inexistente

Formularios autorizados devuelven a veces cuerpo JSON de negocio (`NOT_FOUND`, `Work module not found.`, etc.) en lugar del 404 genérico de modelo.

### 422 — Validación

Formato típico Laravel:

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "task_id": [
      "This sub-task is already assigned for this work module date."
    ]
  }
}
```

### 400

No hay controladores dedicados a 400; peticiones mal formadas pueden acabar en **422** (validación) según el caso.

### 204 — Sin cuerpo

`DELETE` de planning y de assignment responden **204** sin cuerpo JSON.

---

# Endpoints

---

## AUTH

### POST `/api/auth/token`

#### 1. Endpoint overview

| Campo | Valor |
|--------|--------|
| **Método** | `POST` |
| **URL** | `/api/auth/token` |
| **Auth** | No |
| **Descripción** | Emite un token de acceso personal Sanctum para usar `Authorization: Bearer …` en el resto de la API. |

#### 2. Use case

Pantalla de login / intercambio email+password → guardar `token` y adjuntarlo a todas las peticiones posteriores.

#### 3. Request

**Headers:** `Content-Type: application/json` (recomendado).

**Body (JSON):**

```json
{
  "email": "usuario@empresa.com",
  "password": "secreto"
}
```

| Campo | Tipo | Obligatorio | Descripción |
|--------|------|-------------|-------------|
| `email` | string (email) | Sí | Email del usuario. |
| `password` | string | Sí | Contraseña. |

#### 4. Response

**200 OK**

```json
{
  "token_type": "Bearer",
  "token": "1|abcdefghijklmnopqrstuvwxyz0123456789",
  "user": {
    "id": 12,
    "name": "María",
    "email": "usuario@empresa.com"
  }
}
```

| Campo | Descripción |
|--------|-------------|
| `token` | Texto plano del token (solo se muestra una vez). |
| `user` | Identidad mínima; el `company_id` del usuario **no** viene aquí (está en BD / sesión de usuario). |

#### 5. Errors

| Código | Cuándo | Ejemplo |
|--------|--------|---------|
| **401** | Credenciales incorrectas | `{"message":"Invalid credentials."}` |
| **422** | Validación (`email`/`password`) | Errores estándar Laravel en `errors`. |

#### 6. Notes for frontend

- Tratar `401` de este endpoint como “login fallido”.
- Persistir el token de forma segura; renovar llamando de nuevo a este endpoint si implementáis logout revocando tokens en servidor.

---

## HEALTH

### GET `/api/health`

#### 1. Endpoint overview

| Campo | Valor |
|--------|--------|
| **Método** | `GET` |
| **URL** | `/api/health` |
| **Auth** | No |
| **Descripción** | Liveness básico del servicio HTTP. |

#### 2. Use case

Healthcheck de load balancer o “¿la API responde?”.

#### 3. Request

Sin cuerpo.

#### 4. Response

**200**

```json
{
  "status": "ok",
  "service": "planner-api",
  "version": "v0",
  "timestamp": "2026-04-23T12:00:00+00:00"
}
```

#### 5. Errors

No aplica (siempre 200 si el proceso responde).

#### 6. Notes for frontend

No garantiza que MySQL, Redis o Mongo estén bien; usar `/api/ready` para dependencias.

---

### GET `/api/ready`

#### 1. Endpoint overview

| Campo | Valor |
|--------|--------|
| **Método** | `GET` |
| **URL** | `/api/ready` |
| **Auth** | No |
| **Descripción** | Readiness: comprueba MySQL, Mongo y Redis. |

#### 2. Use case

Antes de marcar el despliegue como “OK”; pantallas de estado de infraestructura.

#### 3. Request

Sin cuerpo.

#### 4. Response

**200** si `status` es `"ok"`; **503** si `status` es `"degraded"`.

```json
{
  "status": "ok",
  "service": "planner-api",
  "timestamp": "2026-04-23T12:00:00+00:00",
  "checks": {
    "mysql": { "status": "ok", "latency_ms": 2, "error": null },
    "mongo": { "status": "ok", "latency_ms": 3, "error": null },
    "redis": { "status": "ok", "latency_ms": 1, "error": null }
  }
}
```

#### 5. Errors

| Código | Cuándo |
|--------|--------|
| **503** | Algún check en `fail` → `status: "degraded"`. |

#### 6. Notes for frontend

Usar `checks.*.status` y `error` para diagnóstico; no exponer a usuario final salvo pantalla técnica.

---

## PLANNING

### GET `/api/plannings`

#### 1. Endpoint overview

**GET** `/api/plannings` — **Auth: Sí (Sanctum)** — Lista plannings de la compañía del usuario, con `operator` y `creator` cargados en servidor; el recurso JSON expone principalmente IDs y fechas.

#### 2. Use case

Lista / selector de semanas o periodos planificados.

#### 3. Request

Sin query obligatoria. Headers: `Authorization`, `Accept: application/json`.

#### 4. Response

**200** — Colección Laravel `data` (array de objetos planning):

```json
{
  "data": [
    {
      "id": 5,
      "company_id": 1,
      "name": "Semana 12",
      "date_from": "2026-03-01",
      "date_to": "2026-03-07",
      "status": "draft",
      "operator_id": 3,
      "created_by": 12,
      "created_at": "2026-04-01T10:00:00+00:00",
      "updated_at": "2026-04-01T10:00:00+00:00",
      "deleted_at": null
    }
  ]
}
```

#### 5. Errors

401, 403 (`COMPANY_REQUIRED`).

#### 6. Notes for frontend

No incluye work modules ni assignments; para árbol operativo usar `GET /plannings/{id}/full`.

---

### GET `/api/plannings/{id}`

#### 1. Endpoint overview

**GET** `/api/plannings/{id}` — **Auth: Sí** — Detalle “ligero” del planning (misma forma que un elemento de la lista).

#### 2. Use case

Cabecera de ficha planning antes de cargar el árbol completo.

#### 3. Request

Path: `id` numérico del planning.

#### 4. Response

**200** — Objeto único bajo `data` (mismos campos que en lista).

#### 5. Errors

401, 403, **404** si el planning no existe o no pertenece a la compañía (`findOrFail`).

#### 6. Notes for frontend

Para vista calendario / Tetris usar `full`.

---

### GET `/api/plannings/{id}/full`

#### 1. Endpoint overview

**GET** `/api/plannings/{id}/full` — **Auth: Sí** — Árbol operativo: planning con `operator` anidado, `work_modules` ordenados, y **assignments** filtradas por módulo, fecha y presencia de `operator_id`.

#### 2. Use case

Vista principal de planificación: calendario, columnas por día, bloques por módulo, tarjetas de tareas asignadas.

#### 3. Request

Solo path `id`.

#### 4. Response

**200**

```json
{
  "data": {
    "id": 5,
    "date_from": "2026-03-01",
    "date_to": "2026-03-07",
    "operator": {
      "id": 3,
      "company_id": 1,
      "name": "Operador A",
      "email": "op@example.com",
      "dni": "12345678A",
      "phone": null,
      "status": "active",
      "created_at": "2026-01-01T00:00:00+00:00",
      "updated_at": "2026-01-01T00:00:00+00:00"
    },
    "work_modules": [
      {
        "id": 40,
        "operator_id": null,
        "scheduled_date": "2026-03-02",
        "duration_hours": 4,
        "assignments": [
          {
            "id": 900,
            "task_id": 7,
            "sub_task_id": 55,
            "sub_task_name": "Limpieza zona B",
            "operator_id": 3,
            "status": "pending",
            "started_at": null,
            "completed_at": null
          }
        ]
      }
    ]
  }
}
```

| Campo (nivel) | Descripción |
|----------------|-------------|
| `data.operator` | Operador asignado al **planning**; puede ser `null`. |
| `work_modules[].operator_id` | Operador opcional a nivel **módulo** (persistido en BD; el alta vía API de planning deja a menudo `null`). |
| `assignments[].task_id` | **Padre** (`tasks.id`). |
| `assignments[].sub_task_id` | **Unidad operativa** (`sub_tasks.id`). |
| `assignments[].sub_task_name` | Nombre legible si la relación `subTask` está cargada. |
| `assignments[].status` | `pending` \| `in_progress` \| `completed`. |

**Nota:** Solo se listan assignments con `operator_id` no nulo y alineadas al `work_module_id` y `scheduled_date` del módulo.

#### 5. Errors

401, 403, 404, 422 si el grafo interno es inconsistente (raro; validación de servidor).

#### 6. Notes for frontend

- Construir la UI del Tetris a partir de `work_modules` + `assignments`.
- Distinguir claramente en UI **`sub_task_name`** / `sub_task_id` frente al padre `task_id`.

---

### POST `/api/plannings`

#### 1. Endpoint overview

**POST** `/api/plannings` — **Auth: Sí** — Crea un planning para la compañía del usuario.

#### 2. Use case

“Asistente nueva semana” o botón “Crear planning”.

#### 3. Request

```json
{
  "name": "Semana 12",
  "date_from": "2026-03-01",
  "date_to": "2026-03-07",
  "status": "draft",
  "operator_id": 3
}
```

| Campo | Obligatorio | Descripción |
|--------|-------------|-------------|
| `name` | No | Nullable, string ≤255. |
| `date_from` | Sí | Fecha inicio. |
| `date_to` | Sí | Fecha fin, ≥ `date_from`. |
| `status` | No | String ≤64. |
| `operator_id` | No | Operador activo de la misma compañía. |

#### 4. Response

**201** — `data` con recurso planning (incluye `operator_id`, timestamps, etc.).

#### 5. Errors

401, 403, 422 (fechas, `operator_id` inválido).

#### 6. Notes for frontend

Tras crear, suele seguir `assign-operator` y creación de work modules.

---

### PUT `/api/plannings/{id}`

#### 1. Endpoint overview

**PUT** `/api/plannings/{id}` — **Auth: Sí** — Actualización parcial/total según campos enviados.

#### 2. Use case

Editar nombre, fechas, estado u operador del planning.

#### 3. Request

Campos opcionales con `sometimes`: `name`, `date_from`, `date_to`, `status`, `operator_id` (mismas reglas de operador activo).

Ejemplo:

```json
{
  "name": "Semana 12 (rev.)",
  "date_to": "2026-03-08"
}
```

#### 4. Response

**200** — `data` planning actualizado.

#### 5. Errors

401, 403, 404 (`NOT_FOUND` en authorize), 422 (incl. `date_to` antes que `date_from` tras mezclar con valores actuales).

#### 6. Notes for frontend

Enviar solo campos que cambian.

---

### DELETE `/api/plannings/{id}`

#### 1. Endpoint overview

**DELETE** `/api/plannings/{id}` — **Auth: Sí** — Elimina (soft delete según modelo) el planning accesible por tenant.

#### 2. Use case

Borrar planning desde UI de administración.

#### 3. Request

Sin cuerpo.

#### 4. Response

**204 No Content** — sin JSON.

#### 5. Errors

401, 403, 404.

#### 6. Notes for frontend

No hay cuerpo que parsear en éxito.

---

### POST `/api/plannings/{id}/duplicate`

#### 1. Endpoint overview

**POST** `/api/plannings/{id}/duplicate` — **Auth: Sí** — Clona planning con nuevos `date_from` / `date_to`, copia work modules y assignments (incluye `sub_task_id` y `task_id`).

#### 2. Use case

“Duplicar semana” a otro rango de fechas.

#### 3. Request

```json
{
  "date_from": "2026-04-01",
  "date_to": "2026-04-07"
}
```

Ambos obligatorios; `date_to` ≥ `date_from`.

#### 4. Response

**201** — `data` con el **nuevo** planning (`PlanningResource`).

#### 5. Errors

401, 403, 404, 422.

#### 6. Notes for frontend

El nombre del clon se deriva en servidor (p. ej. sufijo `(copy)`).

---

### POST `/api/plannings/{id}/assign-operator`

#### 1. Endpoint overview

**POST** `/api/plannings/{id}/assign-operator` — **Auth: Sí** — Asigna operador principal al planning (`operator_id` en `plannings`).

#### 2. Use case

Tras crear planning, seleccionar operador responsable antes de rellenar el calendario.

#### 3. Request

```json
{
  "operator_id": 3
}
```

Operador obligatorio, activo, misma compañía.

#### 4. Response

**200** — `data` planning con `operator_id` actualizado.

#### 5. Errors

401, 403, 404, 422.

#### 6. Notes for frontend

Este operador se usa como **fallback** en `prepareForValidation` de `POST /work-modules/{id}/assignments` si no se envía `operator_id` en el body (ver sección assignments).

---

## WORK MODULES

### POST `/api/plannings/{id}/work-modules`

#### 1. Endpoint overview

**POST** `/api/plannings/{id}/work-modules` — **Auth: Sí** — Crea un work module ligado al planning; valida que `scheduled_date` caiga entre `date_from` y `date_to` del planning.

#### 2. Use case

Usuario añade un bloque de día (4h/8h) al planning para colocar assignments.

#### 3. Request

```json
{
  "scheduled_date": "2026-03-02",
  "duration_hours": 4
}
```

| Campo | Obligatorio | Descripción |
|--------|-------------|-------------|
| `scheduled_date` | Sí | Debe estar dentro del rango del planning. |
| `duration_hours` | Sí | `4` u `8` (constantes de negocio). |

#### 4. Response

**201** — `data` (`WorkModuleResource`):

```json
{
  "data": {
    "id": 40,
    "company_id": 1,
    "planning_id": 5,
    "scheduled_date": "2026-03-02",
    "duration_hours": 4,
    "operator_id": null,
    "position": 0,
    "operator": null,
    "created_at": "2026-04-23T10:00:00+00:00",
    "updated_at": "2026-04-23T10:00:00+00:00"
  }
}
```

#### 5. Errors

401, 403, 404 (planning), 422 (fechas, `duration_hours`).

#### 6. Notes for frontend

`operator` anidado solo si se cargó la relación; en este alta suele ser `null`.

---

## TASKS (catálogo)

### GET `/api/tasks`

#### 1. Endpoint overview

**GET** `/api/tasks` — **Auth: Sí** — Catálogo de ítems seleccionables para el calendario.

#### 2. Use case

Cargar lista lateral / picker de tareas al montar el Tetris o filtros de búsqueda.

#### 3. Request

Query opcionales: `search`, `sector`, `subsector`, `rubro` (strings).

#### 4. Response

**200** — Colección en `data`:

```json
{
  "data": [
    {
      "id": 55,
      "name": "Limpieza zona B",
      "rubro": "",
      "sector": "Planta 1",
      "subsector": "Área sur",
      "frecuencia": 0,
      "tiempoPorVez": 0
    }
  ]
}
```

**Crítico:** el campo **`id` es `sub_tasks.id`**. Es el valor que debe enviarse en **`task_id`** del body de **`POST /work-modules/{id}/assignments`** (compatibilidad de nombre; semántica = subtarea).

| Campo | Descripción |
|--------|-------------|
| `id` | **`sub_tasks.id`** (unidad operativa). |
| `name` | Nombre de la subtarea. |
| `sector` / `subsector` | Derivados de ubicación/área en la consulta SQL. |
| `rubro`, `frecuencia`, `tiempoPorVez` | Placeholders numéricos/string según implementación actual. |

#### 5. Errors

401, 403.

#### 6. Notes for frontend

No confundir este `id` con `tasks.id` del bulk sync ni con `task_id` devuelto dentro de un objeto assignment (ese último es el **padre**).

---

## ASSIGNMENTS

### GET `/api/me/assignments`

#### 1. Endpoint overview

**GET** `/api/me/assignments` — **Auth: Sí** — Lista assignments de la compañía para una fecha calendario (por defecto hoy).

#### 2. Use case

Vista “mis tareas del día” para operador o supervisor.

#### 3. Request

Query opcional:

| Parámetro | Descripción |
|-----------|-------------|
| `date` | Fecha `Y-m-d` (opcional; default: fecha actual servidor). |
| `operator_id` | Filtra por operador (opcional). |

#### 4. Response

**200**

```json
{
  "data": [
    {
      "id": 900,
      "task_id": 7,
      "sub_task_id": 55,
      "scheduled_date": "2026-03-02",
      "status": "pending",
      "task_name": "Limpieza zona B",
      "sub_task_name": "Limpieza zona B",
      "location_name": null,
      "area_name": null,
      "description": null,
      "estimated_time": null
    }
  ],
  "meta": {
    "total": 1
  }
}
```

- **`task_name`:** nombre operativo preferente (subtarea si existe, si no padre).
- **`task_id` / `sub_task_id`:** padre vs operativo, como en el resto del documento.

#### 5. Errors

401, 403.

#### 6. Notes for frontend

Campos `location_name`, `area_name`, `estimated_time` reservados (actualmente `null`).

---

### GET `/api/assignments/{id}`

#### 1. Endpoint overview

**GET** `/api/assignments/{id}` — **Auth: Sí** — Detalle de una assignment (misma base que lista + timestamps de ejecución).

#### 2. Use case

Modal detalle / pantalla de ejecución antes de start/complete.

#### 3. Request

Path numérico `id`.

#### 4. Response

**200**

```json
{
  "data": {
    "id": 900,
    "task_id": 7,
    "sub_task_id": 55,
    "scheduled_date": "2026-03-02",
    "status": "in_progress",
    "task_name": "Limpieza zona B",
    "sub_task_name": "Limpieza zona B",
    "location_name": null,
    "area_name": null,
    "description": null,
    "estimated_time": null,
    "started_at": "2026-03-02T08:15:00+00:00",
    "completed_at": null,
    "observations": null
  }
}
```

#### 5. Errors

401, 403, **404** si no existe o no es de la compañía.

#### 6. Notes for frontend

`observations` reservado (`null`).

---

### POST `/api/work-modules/{id}/assignments`

#### 1. Endpoint overview

**POST** `/api/work-modules/{work_module}/assignments` — **Auth: Sí** — Crea una assignment manual vinculada al módulo; resuelve padre `task_id` en servidor y persiste **`sub_task_id`**.

#### 2. Use case

Usuario arrastra un ítem del catálogo (`GET /api/tasks`) a un día/módulo en el calendario.

#### 3. Request

**Headers:** `Authorization: Bearer …`, `Content-Type: application/json`.

```json
{
  "task_id": 55,
  "operator_id": 3
}
```

| Campo | Obligatorio | Descripción |
|--------|-------------|-------------|
| **`task_id`** | Sí | **Semántica: id de `sub_tasks`**, no de `tasks`. Debe existir, no borrada, y estar enlazada a un plan de la compañía vía `plan_items` / `work_plans`. |
| `operator_id` | Sí en reglas finales | Operador activo de la compañía. Si el planning tiene `operator_id` y el cliente **omite** este campo, el servidor **inyecta** el del planning en `prepareForValidation`, por lo que la validación lo ve como presente. |

#### 4. Response

**201**

```json
{
  "data": {
    "id": 900,
    "company_id": 1,
    "work_module_id": 40,
    "task_id": 7,
    "sub_task_id": 55,
    "sub_task_name": "Limpieza zona B",
    "scheduled_date": "2026-03-02",
    "operator_id": 3,
    "created_at": "2026-04-23T10:05:00+00:00",
    "updated_at": "2026-04-23T10:05:00+00:00"
  }
}
```

- **`task_id` en la respuesta:** padre (`tasks.id`).
- **`sub_task_id`:** operativo (`sub_tasks.id`).
- No se devuelve `status` en este JSON de controlador (en BD queda `pending`).

#### 5. Errors

| Código | Caso |
|--------|------|
| **401** | Sin token. |
| **403** | Sin compañía en usuario. |
| **404** | Work module inexistente / otro tenant (`Work module not found.`). |
| **422** | Validación (`task_id` catálogo inválido), subtarea sin padre asignable, fecha módulo fuera del planning, operador obligatorio/faltante, duplicado subtarea+mismo día compañía: `"This sub-task is already assigned for this work module date."` en `errors.task_id`. |

#### 6. Notes for frontend

- **Duplicados:** misma **`sub_task_id`** + misma **`scheduled_date`** + misma **compañía** (y fila no borrada) → error; **no** bloquea dos subtareas distintas con el mismo padre el mismo día.
- **Operador:** si la UI no elige operador, asegurar planning con `operator_id` o enviar `operator_id` explícito.

---

### POST `/api/assignments/{id}/start`

#### 1. Endpoint overview

**POST** `/api/assignments/{id}/start` — **Auth: Sí** — Marca la tarea como en curso.

#### 2. Use case

Operador pulsa “Empezar” en su lista del día.

#### 3. Request

Sin body obligatorio.

#### 4. Response

**200**

```json
{
  "data": {
    "id": 900,
    "status": "in_progress",
    "started_at": "2026-03-02T08:15:00+00:00",
    "completed_at": null
  }
}
```

#### 5. Errors

401, 403, 404, **422** si `status` ≠ `pending` (`errors.status`: solo se puede iniciar en pending).

#### 6. Notes for frontend

Encadenar UI: solo mostrar “Completar” cuando `status === "in_progress"`.

---

### POST `/api/assignments/{id}/complete`

#### 1. Endpoint overview

**POST** `/api/assignments/{id}/complete` — **Auth: Sí** — Cierra la tarea.

#### 2. Use case

Operador pulsa “Completar”.

#### 3. Request

Sin body obligatorio.

#### 4. Response

**200** — mismo shape que `start` con `status: "completed"` y `completed_at` rellenado.

#### 5. Errors

401, 403, 404, **422** si no está `in_progress`.

#### 6. Notes for frontend

Intentar `complete` en `pending` devuelve 422.

---

### POST `/api/assignments/{id}/move`

#### 1. Endpoint overview

**POST** `/api/assignments/{id}/move` — **Auth: Sí** — Cambia `work_module_id` respetando mismo planning, misma fecha calendario que el módulo destino, y que la assignment ya tuviera módulo.

#### 2. Use case

Reorganizar tarjeta entre columnas/slots del **mismo día y mismo planning**.

#### 3. Request

```json
{
  "work_module_id": 41
}
```

#### 4. Response

**200**

```json
{
  "data": {
    "id": 900,
    "work_module_id": 41,
    "operator_id": 3
  }
}
```

#### 5. Errors

401, 403, 404, **422** (módulo sin planning, distinto planning, fecha distinta, assignment sin módulo previo, etc.).

#### 6. Notes for frontend

No sirve para “mover a otro día”; crear nueva asignación o flujo distinto.

---

### DELETE `/api/assignments/{id}`

#### 1. Endpoint overview

**DELETE** `/api/assignments/{id}` — **Auth: Sí** — Soft delete de la fila.

#### 2. Use case

Quitar tarjeta del calendario / deshacer asignación.

#### 3. Request

Sin cuerpo.

#### 4. Response

**204** sin cuerpo.

#### 5. Errors

401, 403, **404**.

#### 6. Notes for frontend

Tras borrar, refrescar `GET /plannings/{id}/full` o estado local.

---

### POST `/api/assignments/bulk`

#### 1. Endpoint overview

**POST** `/api/assignments/bulk` — **Auth: Sí** — Sincroniza assignments en un rango de fechas para la compañía (crear/actualizar/soft-delete las no incluidas).

#### 2. Use case

Sincronización masiva offline-first, otro cliente, o herramientas internas.

#### 3. Request

```json
{
  "date_from": "2026-03-01",
  "date_to": "2026-03-07",
  "assignments": [
    {
      "task_id": 7,
      "scheduled_date": "2026-03-02",
      "operator_id": 3,
      "work_module_id": 40
    },
    {
      "id": 901,
      "task_id": 8,
      "scheduled_date": "2026-03-03",
      "operator_id": 3,
      "work_module_id": null
    }
  ]
}
```

| Campo | Descripción |
|--------|-------------|
| `date_from` / `date_to` | Ventana inclusiva; cada `scheduled_date` debe caer dentro. |
| `assignments[].task_id` | **`tasks.id` (padre)** — semántica distinta del campo homónimo en alta manual. |
| `assignments[].scheduled_date` | Día de la asignación. |
| `assignments[].operator_id` | Obligatorio; operador activo. |
| `assignments[].work_module_id` | Opcional; si se envía, debe ser módulo de la compañía y misma fecha, y dentro del planning del módulo. |
| `assignments[].id` | Opcional; si viene, actualiza esa fila y debe coincidir `task_id` y `scheduled_date` almacenados (mensaje de error menciona parent `task_id`). |

En el servidor, las filas creadas por bulk dejan **`sub_task_id`** en `null` (conviven con filas manuales con subtarea; la deduplicación interna del servicio distingue claves `t:` vs `s:`).

#### 4. Response

**200**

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

#### 5. Errors

401, 403, **422** (validación de filas, ids inválidos, duplicados `task_id`+fecha en payload sin `id`, operadores inválidos, etc.).

#### 6. Notes for frontend

- **No** enviar aquí ids de `GET /api/tasks` como si fueran `tasks.id`: fallará la regla `exists:tasks`.
- Para UI Tetris/manual seguir usando **alta por work module** + catálogo `GET /api/tasks`.

---

## METRICS

### GET `/api/metrics/planning`

#### 1. Endpoint overview

**GET** `/api/metrics/planning` — **Auth: Sí** — Agregados de assignments y módulos con/sin operador en un rango de fechas.

#### 2. Use case

Dashboard resumen de cumplimiento / carga.

#### 3. Request

Query obligatoria:

```
?date_from=2026-03-01&date_to=2026-03-07
```

#### 4. Response

**200**

```json
{
  "data": {
    "total_assignments": 120,
    "completed_assignments": 80,
    "completion_rate": 0.6666666666666666,
    "assigned_modules": 15,
    "unassigned_modules": 2
  }
}
```

| Campo | Descripción |
|--------|-------------|
| `total_assignments` | Cuenta assignments no borradas en rango. |
| `completed_assignments` | Con `status === "completed"`. |
| `completion_rate` | `completed / total` o `0` si total 0. |
| `assigned_modules` / `unassigned_modules` | Work modules con `operator_id` no nulo / nulo en el rango. |

(No se exponen en este JSON los contadores internos `in_progress` / `pending`; solo vía servicio interno.)

#### 5. Errors

401, 403, **422** si faltan query params o no son fechas válidas.

#### 6. Notes for frontend

`completion_rate` es float en bruto; formatear porcentaje en cliente.

---

## Resumen rápido para implementadores

1. **Catálogo Tetris:** `GET /api/tasks` → usar **`id`** como **`task_id`** en **`POST /work-modules/{id}/assignments`**.
2. **Respuestas assignment:** separar mentalmente **`sub_task_id`** (operativo) y **`task_id`** (padre).
3. **Duplicados día:** a nivel **`sub_task_id`** + compañía + fecha (manual).
4. **Bulk:** `task_id` = **`tasks.id`**; no mezclar con el catálogo de subtareas.
5. **Estados:** `start` solo en `pending`; `complete` solo en `in_progress`.
6. **Árbol UI:** `GET /plannings/{id}/full` es la fuente de verdad del planning runtime.

---

*Documento generado para consumo de frontend; las respuestas exactas pueden incluir campos adicionales nulos o timestamps en formato ISO8601 según datos reales.*
