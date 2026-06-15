# planner-api

Docker-first **Laravel API** for the planner backend programme. All HTTP routes are under **`/api`**. No Blade UI. **MySQL** holds operational relational data; **MongoDB** stores import/idempotency history; **Redis** backs cache/queue infrastructure.

## Milestone 2 scope (delivered)

This repo state is intended to **close Milestone 2**: reproducible Docker stack, health/readiness, **contract-first plan import** with JSON Schema v1, normalisation, transactional MySQL persistence, Mongo audit/history, **`Idempotency-Key`** semantics, and **minimal Sanctum Bearer auth** on import.

| Method | Path | Auth | Role in M2 |
|--------|------|------|------------|
| GET | `/api/health` | Public | Liveness |
| GET | `/api/ready` | Public | MySQL + Mongo + Redis checks |
| POST | `/api/auth/token` | Public | Issue personal access token (`email`, `password`) |
| POST | `/api/plans/import` | Bearer token | Validated import + idempotency |

Other `/api/*` routes (planner preview, stub assignments, etc.) exist for integration scaffolding but are **not** the hardened M2 contract surface; treat **import + health + ready + token** as the reportable set.

**Technical closeout / handoff:** [docs/99-milestone-2-closeout.md](docs/99-milestone-2-closeout.md).

**Import contract (schema, errors, idempotency):** [docs/contracts/README.md](docs/contracts/README.md).

### How `Idempotency-Key` works (summary)

1. Send a **non-empty** `Idempotency-Key` header on every `POST /api/plans/import` (after authenticating).
2. The server fingerprints the **raw JSON body** with **SHA-256** (hex). Same key + same bytes → **replay** (HTTP **200** after an initial **201**, same JSON body). Same key + different bytes → **409** (`IDEMPOTENCY_CONFLICT`).
3. Failed validations (**422**) are also stored per key+body so intentional retries get a stable response.
4. Full detail: [docs/contracts/README.md](docs/contracts/README.md#idempotency).

### Known limitations (M2)

- **No single distributed transaction** across MySQL and Mongo; see closeout doc for consistency implications.
- **No outbox / async import pipeline** in this milestone.
- **No RBAC, tenant context, or correlation-id** middleware yet.
- Seeded API user is for **local/demo** only (`planner-api@example.test` after `db:seed`).

## Running tests

With the stack up:

```bash
docker compose exec app php artisan test
```

Feature tests cover health, readiness, token issuance, import (including **401** without token, schema **422**, idempotency **400/409**, replay **200**, empty importable set). See [docs/02-dev/02-running-tests.md](docs/02-dev/02-running-tests.md).

## Prerequisites

- Docker and Docker Compose
- (Optional) Make, jq (for pretty-printed JSON in `make ready` / `make health`)

## Quick start

From the repo root:

```bash
# Build and start the stack
docker compose up -d --build

# Install PHP dependencies
docker compose exec app composer install

# Generate application key
docker compose exec app php artisan key:generate

# Run migrations (MySQL)
docker compose exec app php artisan migrate

# Verify: health endpoint
curl http://localhost:8088/api/health

# Verify dependencies: readiness endpoint
curl http://localhost:8088/api/ready

# Optional: seed baseline + API user for manual import tests (see Authentication)
docker compose exec app php artisan db:seed
```

### React frontend (Vite, optional UI)

With the default Compose file, **`docker compose up`** also starts the **`frontend`** service (Vite on **http://localhost:5173**). The API stays on **http://localhost:8088**. Ports, env vars, proxy behaviour, and team workflow: **[docs/frontend-docker-integration.md](docs/frontend-docker-integration.md)**.

## Authentication (Bearer, Milestone 2)

Plan import is protected with **Laravel Sanctum** personal access tokens (`Authorization: Bearer <token>`). Health and readiness stay public.

### POST /api/auth/token

Issues a token. Request body (JSON):

| Field      | Required |
|------------|----------|
| `email`    | yes      |
| `password` | yes      |

**Valid credentials (200):**

```json
{
  "token_type": "Bearer",
  "token": "<plain-text-token>",
  "user": { "id": 1, "name": "…", "email": "…" }
}
```

**Invalid credentials (401):**

```json
{ "message": "Invalid credentials." }
```

After `php artisan db:seed`, a dev user exists (from `ApiAccessUserSeeder`): **`planner-api@example.test`** / **`password`**. Change or remove this in non-local environments.

### Example: obtain token

```bash
curl -s -X POST http://localhost:8088/api/auth/token \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"planner-api@example.test","password":"password"}'
```

### Example: import with token

Use the `token` value from the response and a unique `Idempotency-Key` per logical import:

```bash
TOKEN="<paste-token-here>"
curl -s -w "\nHTTP %{http_code}\n" -X POST http://localhost:8088/api/plans/import \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Idempotency-Key: demo-$(date +%s)" \
  -d @docs/example_payload_planner.json
```

### Example: import without token → 401

```bash
curl -s -w "\nHTTP %{http_code}\n" -X POST http://localhost:8088/api/plans/import \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Idempotency-Key: no-auth-demo" \
  -d '{"companyName":"X","sectors":[]}'
```

Expected JSON body includes `"message": "Unauthenticated."` and HTTP **401**.

## API endpoints

### GET /api/health

Liveness check: app is running and responding. No dependency checks.

**Response (200):**

```json
{
  "status": "ok",
  "service": "planner-api",
  "version": "v0",
  "timestamp": "2025-03-04T12:00:00+00:00"
}
```

### GET /api/ready

Readiness check: connectivity to MySQL, MongoDB, and Redis. Use for load balancers or orchestration.

**Response when all dependencies are OK (200):**

```json
{
  "status": "ok",
  "service": "planner-api",
  "timestamp": "2025-03-04T12:00:00+00:00",
  "checks": {
    "mysql": { "status": "ok", "latency_ms": 2, "error": null },
    "mongo": { "status": "ok", "latency_ms": 1, "error": null },
    "redis": { "status": "ok", "latency_ms": 0, "error": null }
  }
}
```

**Response when any dependency fails (503):**

```json
{
  "status": "degraded",
  "service": "planner-api",
  "timestamp": "2025-03-04T12:00:00+00:00",
  "checks": {
    "mysql": { "status": "ok", "latency_ms": 1, "error": null },
    "mongo": { "status": "fail", "latency_ms": null, "error": "Connection refused" },
    "redis": { "status": "ok", "latency_ms": 0, "error": null }
  }
}
```

The endpoint never throws; it always returns a JSON body with `status`, `service`, `timestamp`, and `checks` (each with `status`, `latency_ms`, `error`).

## Make targets

| Target   | Description                    |
|----------|--------------------------------|
| `make up`    | Start containers               |
| `make down`  | Stop containers                |
| `make build` | Build images                   |
| `make install` | `composer install` in app   |
| `make key`   | Generate APP_KEY               |
| `make migrate` | Run migrations              |
| `make test`   | Run PHPUnit tests              |
| `make logs`   | Follow container logs          |
| `make bash`   | Shell into app container       |
| `make health` | Curl GET /api/health (optional: jq) |
| `make ready` | Curl GET /api/ready (optional: jq)  |
| `make doctor` | Container status + health + port summary |

## Ports

| Service | Host port |
|---------|-----------|
| nginx   | 8088      |
| MySQL   | 3307      |
| MongoDB | 27018     |
| Redis   | 6380      |

## Troubleshooting readiness failures

If `/api/ready` returns **503** or one of `checks` has `"status": "fail"`:

- **Ports**: Ensure nothing else is using 3307, 27018, or 6380 on the host. The app container talks to `mysql`, `mongo`, and `redis` by service name inside the Docker network; host ports matter only for your own tools.
- **Volumes**: After a bad shutdown, data volumes can leave MySQL/Mongo/Redis in a bad state. Try `docker compose down -v` (removes volumes) then `docker compose up -d` and re-run migrations; only do this if you can afford to lose local data.
- **Credentials**: Match `.env` to `docker-compose.yml`: `DB_*` for MySQL, `MONGO_DB_*` for MongoDB, `REDIS_*` for Redis. Wrong username/password or database name will show as connection errors in `checks.*.error`.
- **Start order**: The app container waits for mysql, mongo, and redis to be healthy before starting. If readiness still fails after startup, check `docker compose logs app` and each service’s logs.

## Documentation

- [Auth multi-cuenta: memberships, X-Company-Id y licencias](docs/auth-company-context.md)
- [Superadmin: alta de cuentas/licencias y acceso del dueño](docs/superadmin-access.md)
- [Matriz de permisos por rol (guards de endpoints)](docs/permissions.md)
- [Plan de implementación de auth (etapas y estado)](docs/auth-implementation-plan.md)
- [QA — comandos y datos de prueba (demo:roles)](docs/qa/README.md)
- [Overview and scope](docs/00-overview.md)
- [Milestone 2 closeout / handoff](docs/99-milestone-2-closeout.md)
- [Architecture](docs/01-architecture/)
- [Local setup and tests](docs/02-dev/)
- [API contracts — import, idempotency, errors](docs/contracts/README.md)
- [Architecture Decision Records (ADRs)](docs/04-decisions/)
- [Milestone 1 closeout](docs/99-milestone-1-closeout.md)

## Decisions (ADRs)

- [ADR-0001: Docker-first](docs/04-decisions/ADR-0001-docker-first.md)
- [ADR-0002: Dual DB (MySQL + Mongo)](docs/04-decisions/ADR-0002-dual-db-mysql-mongo.md)
