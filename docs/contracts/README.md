# API contracts (Milestone 2)

Contract-first definitions for the planner API, with **plan import** as the hardened surface for this milestone.

## Canonical schema (import)

- **JSON Schema Draft 07:** [plan-import-v1.schema.json](plan-import-v1.schema.json)
- **HTTP endpoint:** `POST /api/plans/import` (requires authentication — see below)

The schema requires `companyName` (string, `minLength: 1`) and a non-empty `sectors` tree. **Note:** Laravel’s global **`TrimStrings`** middleware runs on JSON values, so a `companyName` that is only whitespace becomes `""` before validation and typically fails the schema (**422** `JSON Schema validation failed.`). If a non-empty string still trims to empty inside `ImportPlannerPlanAction`, the API returns **422** with `companyName is required and cannot be blank.` (defence in depth).

Human-oriented field notes and legacy keys: [planner-payload-shape.md](planner-payload-shape.md) (complement to the schema, not a substitute).

## Authentication

| Endpoint | Auth |
|----------|------|
| `POST /api/plans/import` | `Authorization: Bearer <token>` (Sanctum personal access token) |
| `POST /api/auth/token` | Public; body `email`, `password` → returns `token` |

Details and curl examples: [README principal](../../README.md#milestone-2-scope-delivered).

## Request shape (summary)

Root object (additional properties allowed for legacy tolerance):

- `companyName` (string, required for schema)
- `sectors` (array, ≥ 1 item), each sector: `name`, `subsectors[]` → `name`, `tasks[]` (task objects tolerate extra fields)

Example file used in docs and manual tests: [../example_payload_planner.json](../example_payload_planner.json).

## Successful import response (**201**)

First-time success:

```json
{
  "data": {
    "work_plan_id": 1,
    "source_ingestion_id": "01ARZ3NDEKTSV4RRFFQ69G5FAV",
    "company_id": 1,
    "imported_items_count": 1,
    "skipped_items_count": 0,
    "schema_version": "1"
  }
}
```

`schema_version` matches the validator constant for the deployed schema.

## Idempotency

1. Send header **`Idempotency-Key`**: non-empty string, unique per logical operation (or intentionally reused for retries).
2. Server computes **`SHA-256` (hex)** of the **raw** HTTP body bytes.
3. **First request** with that key: executes import (or validation path), persists outcome in Mongo, returns **201** (success) or **422** (validation), etc.
4. **Replay** same key + **identical body** (same checksum): returns stored JSON; if the stored status was **201**, the HTTP status becomes **200** (body unchanged).
5. **Conflict** same key + **different body**: **409** — do not retry blindly; use a new key or the original body.

## Error responses (import)

All import error bodies are JSON. Common patterns:

### **400** — missing idempotency header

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

### **401** — unauthenticated (no/invalid Bearer token)

Handled by Laravel for `api/*` JSON clients:

```json
{ "message": "Unauthenticated." }
```

### **409** — idempotency conflict

```json
{
  "message": "Idempotency-Key was already used with a different request body.",
  "errors": [
    {
      "code": "IDEMPOTENCY_CONFLICT",
      "message": "Reuse the same body or use a new Idempotency-Key."
    }
  ]
}
```

### **422** — schema or business rules

Typical fields:

- `message` — short description
- `schema_version` — present for schema failures and post-schema validation failures
- `errors` — array (schema issues from validator, or structured entries for “no importable items”, blank `companyName` after trim, etc.)

Example (schema failure):

```json
{
  "message": "JSON Schema validation failed.",
  "schema_version": "1",
  "errors": [ … ]
}
```

### **500** — unexpected server error

Unhandled exceptions use the framework handler; in API context expect JSON with a message (do not rely on a stable envelope for M2 — treat as operational incident).

## JSON envelope consistency (M2)

| Context | Envelope |
|---------|----------|
| Import success | `{ "data": { … } }` |
| Import **400** / **409** / **422** (application) | `message` + `errors` (array); `schema_version` when schema or post-schema validation applies |
| Auth token **401** | `{ "message": "Invalid credentials." }` |
| Auth **422** (Laravel validation) | `{ "error": { "code": "VALIDATION_ERROR", … } }` (see `App\Exceptions\Handler`) |

This mix is intentional for M2: import paths are normalised; token endpoint stays minimal.

## Limitations (contract level)

- No guarantee of **atomicity across MySQL and Mongo** in a single distributed transaction (see [Milestone 2 closeout](../99-milestone-2-closeout.md)).
- No **outbox** or async completion semantics in M2.
