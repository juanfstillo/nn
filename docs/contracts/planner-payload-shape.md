# Planner payload — forma y campos (complemento al schema)

**Contrato HTTP de import:** usar [plan-import-v1.schema.json](plan-import-v1.schema.json) como fuente normativa para `POST /api/plans/import`.

Este documento describe la **forma** y el mapeo a la normalización operativa. Basado en `database/fixtures/planner_sample.json`, `PlannerPayloadNormalizer` y flujos Planner relacionados.

## Raíz del JSON

| Campo | Uso | Reglas actuales (HTTP) |
|-------|-----|------------------------|
| `companyName` | Nombre comercial → `WorkPlan` / `Company` en import | `sometimes`, nullable string |
| `companySize` | Solo preview / metadata UI | opcional |
| `mail` | Contacto | opcional |
| `name` | Contacto | opcional |
| `phone` | Contacto (en fixture es número; regla `nullable` acepta mixed) | opcional |
| `factura` | Flags Planner | opcional bool |
| `emailFactura` | Facturación | opcional email |
| `sectors` | Árbol obligatorio | **required** array no vacío (validación servicio) |

## `sectors[]` (sector = ubicación lógica en Planner)

| Campo | Uso |
|-------|-----|
| `name` | Nombre del sector → **location** en proyección CHECK (`locations[].name`) |

## `sectors[].subsectors[]` (subsector = área)

| Campo | Uso |
|-------|-----|
| `name` | **area** (`areas[].name`) emparejada con `location_name` del sector padre |

## `sectors[].subsectors[].tasks[]`

Cada elemento es un objeto; no hay reglas Laravel por campo de tarea hoy, salvo que el array exista.

| Campo (fixture / tolerados) | Uso en normalización operativa |
|-----------------------------|---------------------------------|
| `name` | **task_name** → futuro `SubTask` por nombre |
| `surface` | Texto; persistencia fina H3+ |
| `intensity` | Texto; catálogo `intensities` después |
| `frecuency` | Código frecuencia legacy (warning validación si aparece la clave) |
| `recommendedFrequency` | Alternativa a `frecuency` para `frequency_code` |
| `surfaceSize` | Entero → `surface_size` |
| `tiempoPorVez` | Entero → `estimated_seconds` |
| `id`, `rubro`, `surfaceId`, etc. | Presentes en fixture; **no** usados hoy en la proyección mínima; conviene tolerarlos en schema futuro como `additionalProperties` en tareas |

## Proyección única (`PlannerPayloadNormalizer::normalizeForOperationalImport`)

Salida estable:

- `company.external_name` ← `companyName`
- `locations[]` — una entrada por sector (orden del payload; duplicados de nombre no se colapsan)
- `areas[]` — `{ location_name, name }` por subsector
- `plan_items[]` — una fila por tarea con `location_name`, `area_name`, `task_name`, campos numéricos/texto arriba (`location_name` desambigua áreas repetidas entre ubicaciones)

## Incompatibilidades / deuda próximo PR

- Validación HTTP (`PlannerPayloadRequest`) y validación de negocio (`PlannerValidationService`) deben mantenerse alineadas; el schema v1 unificará el criterio.
- Tareas sin `name` generan `task_name` vacío: el import real debe decidir reject vs skip.
- `phone` como entero en payloads legacy: al definir schema, permitir `number` o forzar string en cliente.
