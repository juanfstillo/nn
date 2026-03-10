# planner-api

Docker-first Laravel API for the 8-week backend plan. All endpoints are under `/api`. No Blade views; MySQL (operational data) + MongoDB (historical payloads) + Redis (cache/queue).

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
```

## API endpoints

### GET /api/health

Liveness check: app is running and responding. No dependency checks.

**Response (200):**

```json
{
  "status": "ok",
  "service": "planner-api",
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

- [Overview and scope](docs/00-overview.md)
- [Architecture](docs/01-architecture/)
- [Local setup and tests](docs/02-dev/)
- [API contracts (schemas)](docs/contracts/README.md)
- [Architecture Decision Records (ADRs)](docs/04-decisions/)
- [Milestone 1 closeout](docs/99-milestone-1-closeout.md)

## Decisions (ADRs)

- [ADR-0001: Docker-first](docs/04-decisions/ADR-0001-docker-first.md)
- [ADR-0002: Dual DB (MySQL + Mongo)](docs/04-decisions/ADR-0002-dual-db-mysql-mongo.md)
