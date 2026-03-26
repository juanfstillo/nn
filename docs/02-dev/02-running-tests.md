# Running tests

## Inside Docker (recommended)

From the repo root (containers running):

```bash
docker compose exec app php artisan test
```

Or with PHPUnit directly:

```bash
docker compose exec app ./vendor/bin/phpunit
```

## What the suite demonstrates (Milestone 2)

| Suite / test class | Intent |
|--------------------|--------|
| `HealthEndpointTest` | `GET /api/health` structure and **200** |
| `ReadyEndpointTest` | `GET /api/ready` shape, **200** when dependencies OK, **503** when degraded |
| `AuthTokenTest` | `POST /api/auth/token` — valid credentials → token; invalid → **401**; missing fields → **422** |
| `PlanImportTest` | Full import matrix: **201** success, **422** schema / no importable items, **422** blank `companyName` after trim, **400** without `Idempotency-Key`, **401** without Bearer, **200** idempotent replay, **409** key conflict, Mongo history |
| `MongoConnectivityTest`, `MySqlConnectivityTest` | Drivers and connectivity in the Docker network |
| Unit tests | Schema validator, normaliser, planner validation service |

Use these classes as **evidence** in milestone reports or demos.

## Test suites

- **Feature**: HTTP and integration; require Docker for DB connectivity tests.
- **Unit**: Isolated tests (validators, normaliser, etc.).

## Database for tests

Tests use MySQL (and Mongo where applicable) as configured in `phpunit.xml` (hosts point at Docker service names: `mysql`, `mongo`, `redis`). For a dedicated test database, set e.g. `DB_DATABASE=planner_test` in `phpunit.xml` and create that database in MySQL.

## PHPUnit configuration

`phpunit.xml` includes `<source>` include/exclude for coverage. HTML reports require **PCOV** or **Xdebug** in the container, for example:

```bash
docker compose exec app ./vendor/bin/phpunit --coverage-html build/coverage
```
