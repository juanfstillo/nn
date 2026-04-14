# Milestone 3 — Runtime operativo (cierre formal)

Documento de cierre para **cliente / CTO**: alcance entregado, contrato HTTP del runtime, persistencia de histórico en Mongo, métricas, límites explícitos y posición para evolución futura.

**Prefijo API:** todas las rutas bajo `/api` (véase `routes/api.php`).

---

## 1. Runtime API

### 1.1 Ciclo de vida de assignments (MySQL)

Estados persistidos en `assignments.status`:

| Estado           | Significado                          |
|------------------|--------------------------------------|
| `pending`        | Creada / sincronizada, no iniciada   |
| `in_progress`    | Iniciada en campo                    |
| `completed`      | Cerrada en campo                     |

Transiciones **válidas** (servidor):

1. `pending` → `in_progress` mediante **`POST /api/assignments/{id}/start`** (se rellena `started_at`).
2. `in_progress` → `completed` mediante **`POST /api/assignments/{id}/complete`** (se rellena `completed_at`).

Cualquier otra transición devuelve **422** (validación de negocio). No existe estado “pausado” ni `PATCH` genérico de estado: el contrato es explícito (`start` / `complete`).

Otras operaciones sobre asignaciones (siempre con **Bearer Sanctum** y ámbito `company_id` del usuario):

- **Sincronización masiva:** `POST /api/assignments/bulk` (cuerpo con rango de fechas y lista de filas; soft-delete de filas del rango no incluidas en el payload).
- **Mover entre módulos:** `POST /api/assignments/{id}/move`.
- **Borrado lógico:** `DELETE /api/assignments/{id}`.

Listado y detalle para operación / front:

- **`GET /api/me/assignments`**: asignaciones de la empresa en una fecha (por defecto **hoy**). Query opcional: `date`, `operator_id` (operador de la misma empresa).
- **`GET /api/assignments/{id}`**: detalle de una asignación de la empresa (404 si no pertenece al tenant).

### 1.2 Planning y módulos (contexto del runtime)

Sin planning no hay “día de trabajo” estructurado en API; con planning:

- CRUD de **plannings**, asignación de operador al planning, creación de **work modules** anclados, duplicado de planning, vista **`GET /api/plannings/{id}/full`** (grafo cargado y validado cuando aplica).

Alta de asignación en un módulo:

- **`POST /api/work-modules/{id}/assignments`** (tarea de catálogo + operador según reglas de dominio).

Catálogo de tareas para armar planning:

- **`GET /api/tasks`** (filtros de búsqueda opcionales).

### 1.3 Métricas (mismo middleware)

- **`GET /api/metrics/planning?date_from=…&date_to=…`**: agregados por empresa y rango de fechas (ver sección 3).

### 1.4 Autenticación

Todas las rutas anteriores del runtime (salvo health/ready/token) van con **`auth:sanctum`**: token personal vía `POST /api/auth/token`.

---

## 2. Snapshot Mongo

### 2.1 Qué se guarda

Colección **`planning_snapshots`** (modelo Laravel Mongo). Cada documento incluye metadatos (`company_id`, `planning_id`, `date_from`, `date_to`, `created_at`) y un campo **`snapshot`**: JSON producido por **`PlanningSnapshotMapper`** (independiente del layer HTTP de Resources), alineado con la forma de **`GET /api/plannings/{id}/full`**.

Contenido típico del `snapshot`: planning, operador, módulos de trabajo y, por asignación incluida en el módulo (misma fecha, con operador): `id`, `task_id`, `operator_id`, `status`, `started_at`, `completed_at` (timestamps en ISO 8601 cuando existen).

### 2.2 Cuándo se dispara

Escritura **append-only** (nueva fila/documento por evento de guardado), en línea con la petición HTTP, de forma **best-effort** (no revierte la transacción MySQL si Mongo falla):

- Tras **sincronización bulk** de asignaciones (para plannings afectados en el rango).
- Tras **crear asignación** en un work module ligado a un planning.
- Tras **mover** una asignación (re-snapshot de plannings origen/destino si aplica).
- Tras **duplicar** un planning.
- Tras **`start`** y **`complete`** de una asignación cuyo módulo tiene `planning_id`.

Si Mongo no está disponible o la serialización falla, el flujo principal **no se interrumpe**; el error se registra en log (`Planning snapshot failed`, con `company_id`, `planning_id`, mensaje) para auditoría operativa.

### 2.3 Limitación: no hay transacción distribuida

**MySQL** (estado operativo canónico) y **Mongo** (histórico / lectura posterior) **no** participan en una misma transacción ACID distribuida. Es posible, en teoría, commit en MySQL y fallo o ausencia de escritura en Mongo en el mismo request. La mitigación actual es: comportamiento best-effort + **logging** de fallos; la fuente de verdad para ejecución en tiempo real sigue siendo **MySQL**.

---

## 3. Métricas

### 3.1 Definición de `completion_rate`

Sobre **asignaciones** (`assignments`) de la empresa, con `scheduled_date` **inclusive** en `[date_from, date_to]` y no borradas (`deleted_at` null):

\[
\text{completion\_rate} = \begin{cases}
\dfrac{\text{completed}}{\text{total}} & \text{si total} > 0 \\[0.5em]
0.0 & \text{si total} = 0
\end{cases}
\]

Donde **completed** cuenta filas con `status = completed`. El endpoint además expone `total_assignments` y `completed_assignments` tal cual los agrega el servicio.

### 3.2 Alcance

- **Temporal:** solo filas cuya `scheduled_date` cae en el rango solicitado (comparación por fecha de calendario).
- **Tenant:** solo `company_id` del usuario autenticado.
- **Work modules en la misma respuesta:** el endpoint devuelve también **`assigned_modules`** / **`unassigned_modules`** (conteo de módulos con `operator_id` no nulo vs nulo en el mismo rango de fechas sobre `work_modules`).

No filtra por un `planning_id` concreto: es una vista **operativa por empresa y ventana de fechas** (útil para tableros y seguimiento de carga).

---

## 4. Limitaciones (honestas)

| Tema | Estado |
|------|--------|
| **Async real** | No hay colas de dominio ni workers dedicados al runtime de planning/ejecución; las operaciones son **síncronas** en el request HTTP. |
| **Outbox** | No hay tabla outbox ni patrón outbox para acoplar MySQL ↔ Mongo con reintentos garantizados. |
| **Event-driven** | No hay bus de eventos de dominio (p. ej. `PlanImported` consumido de forma asíncrona) para el runtime descrito aquí. La idempotencia de **import** de planes (M2) sigue siendo propia del endpoint de import en Mongo, no sustituye un bus de eventos general. |
| **RBAC fino** | Autorización principalmente por **tenant** (`company_id`); no hay policies por rol de aplicación en todos los recursos. |
| **“Yo” operario vs usuario app** | `GET /me/assignments` filtra por empresa y fecha (y opcionalmente `operator_id`); no hay enlace formal usuario LDAP ↔ operador en este documento: el producto puede exigir `operator_id` en query para tablets por operario. |

Estas limitaciones son **aceptadas** en el alcance del milestone si el objetivo es **runtime mínimo** y trazabilidad en Mongo **best-effort**.

---

## 5. Estado del sistema

### 5.1 Listo para uso operativo

Con los matices anteriores, el sistema permite:

- Definir **plannings** y **módulos**, asignar **tareas** y **operadores**, ejecutar **start/complete**, sincronizar por **bulk**, consultar **lista / detalle** de asignaciones y **métricas** por rango.
- Persistir **histórico versionado** del planning en Mongo cuando la infraestructura lo permite, incluyendo estado de ejecución en el snapshot cuando se ha disparado el guardado.

Hay **tests de feature** que cubren flujos representativos (planning, ejecución de assignments, métricas), como evidencia técnica de regresión.

### 5.2 Preparado para escalar a async en el futuro

La separación actual (**MySQL operativo**, **Mongo histórico**, **mapper de snapshot** desacoplado de la API, **logging** en fallos de snapshot) reduce el coste de introducir más adelante:

- **Outbox** en MySQL + job que escriba Mongo con reintentos.
- **Colas** para import o para fan-out de eventos.
- **Eventos de dominio** sin cambiar el contrato público mínimo del runtime ya expuesto.

Ese trabajo se etiqueta explícitamente como **post–Milestone 3**, no como deuda oculta del entregable actual.

---

## Referencias en repo

| Área | Ubicación principal |
|------|---------------------|
| Rutas API | `routes/api.php` |
| Ejecución | `AssignmentExecutionService`, `AssignmentController` |
| Snapshots | `PlanningSnapshotService`, `PlanningSnapshotMapper`, `app/Models/Mongo/PlanningSnapshot.php` |
| Métricas | `PlanningMetricsService`, `PlanningMetricsController` |
| Tests | `tests/Feature/PlanningFlowTest.php`, `AssignmentExecutionTest.php`, `PlanningMetricsTest.php` |

---

*Documento generado como cierre formal del Milestone 3 (runtime). Para import contractual e idempotencia del planner, seguir documentación de Milestone 2 (`docs/contracts`, `docs/99-milestone-2-closeout.md`).*
