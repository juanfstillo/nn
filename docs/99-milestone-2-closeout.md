# Milestone 2 (Hito 2) — technical closeout

Internal handoff and report. No marketing claims; factual state of the codebase as of this milestone.

## 1. Status

**Milestone 2 is closed** for delivery purposes: contract-first plan import, dual persistence (MySQL operational + Mongo history), idempotency, minimal API authentication, automated tests, and documentation aligned with behaviour.

## 2. Implemented capabilities

| Area | What ships |
|------|------------|
| Runtime | Docker Compose: nginx, PHP-FPM, MySQL 8, MongoDB 6, Redis 7 |
| Observability (minimal) | `GET /api/health` (liveness), `GET /api/ready` (dependencies) |
| Import contract | JSON Schema v1: [`contracts/plan-import-v1.schema.json`](contracts/plan-import-v1.schema.json) |
| Validation | Schema validation before business logic; normalisation in `PlannerPayloadNormalizer` |
| HTTP API | `POST /api/plans/import` (protected), `POST /api/auth/token` (public token issuance) |
| Auth | Laravel Sanctum personal access tokens; `Authorization: Bearer <token>` on import |
| MySQL | Transactional create: company/location/area/sub-task wiring, `work_plans`, `plan_items` (baseline catalog required) |
| MongoDB | Append-style `plan_import_history`: idempotency key, checksum, stored response, audit fields |
| Idempotency | Header `Idempotency-Key`; checksum = SHA-256 of raw request body; replay **200** after **201**; conflict **409** if same key, different body |
| Errors | **400** missing key, **401** unauthenticated import, **409** idempotency conflict, **422** schema / business validation (including empty `companyName` after trim, no importable items) |

## 3. Technical decisions (frozen for M2)

- **Sanctum** for API tokens only (no JWT, no OAuth, no refresh protocol in this milestone).
- **Contract-first import**: schema version tracked in validator and echoed on relevant **422** bodies.
- **Idempotency storage in Mongo** decouples replay from MySQL re-execution; first success stores **201** payload; replays return **200** with identical JSON.
- **No distributed transaction** between MySQL and Mongo: see limitations below.
- **Laravel `TrimStrings`** applies to JSON input: a `companyName` of only whitespace becomes empty and is rejected by JSON Schema (**422**) before domain logic; `ImportPlannerPlanAction` still guards empty post-trim as defence in depth.

## 4. Evidence for reports / demos

- **Tests**: `docker compose exec app php artisan test` — feature coverage includes `HealthEndpointTest`, `ReadyEndpointTest`, `AuthTokenTest`, `PlanImportTest` (full import and idempotency matrix).
- **Manual**: README curl examples for token + import + **401** without token.
- **Contract**: `docs/contracts/README.md` + JSON Schema file + example payload `docs/example_payload_planner.json`.

## 5. Known limitations (accepted in M2)

- **MySQL + Mongo are not one atomic unit**: if the process fails after committing MySQL but before a successful Mongo write, history may be incomplete for that request; replays rely on Mongo as source of truth once a record exists. Mitigation for production would be outbox/retry (Hito 3+).
- **No outbox, no async import, no queues** for ingestion.
- **No RBAC, no tenant/context** on requests beyond “authenticated user can import”.
- **No correlation-id** middleware or distributed tracing.
- **Dev seed user** (`ApiAccessUserSeeder`) is for local/demo only; must not be assumed in production.
- **Planner preview/normalise endpoints** under `/api/planner/*` remain separate from the import contract; not all are hardened to the same degree as import.

## 6. Suggested scope for Milestone 3 (not implemented here)

- Stronger **multi-tenancy / context** (company scope on token or header).
- **RBAC / policies** on import and related resources.
- **Outbox or compensating flows** to tighten MySQL/Mongo consistency.
- **Observability**: correlation IDs, structured logging, metrics.
- **Rate limits / abuse controls** beyond default Laravel `throttle:api`.
- **OpenAPI** generated or maintained alongside schemas (if team standard requires it).

## 7. File map (import path)

- `App\Http\Controllers\Api\PlanImportController` → `PlanImportRequest` + `PlanImportCoordinator`
- `PlanImportCoordinator`: idempotency, schema validation, Mongo history, delegates MySQL work to `ImportPlannerPlanAction`
- `ImportPlannerPlanAction`: normalisation, transactional MySQL persistence

---

*Document version: milestone 2 closeout. Update when M3 boundaries are agreed.*
