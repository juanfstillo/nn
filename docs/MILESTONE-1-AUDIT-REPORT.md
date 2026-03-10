# Milestone 1 Audit Report

**Project:** planner-api  
**Scope:** Full technical assessment for Milestone 1 closeout and Milestone 2 readiness  
**Date:** 2025-03-06

---

## 1. Executive Summary

The repository is a **docker-first Laravel 10 API** with a clear stack: nginx, php-fpm, MySQL 8, MongoDB 6, Redis 7. The foundation is largely in place: Laravel is fresh, routes are under `/api`, health and readiness endpoints exist and are tested, and the documented architecture (Actions, DTO, Domain, Repositories, Services, Support) is scaffolded with READMEs. Documentation (overview, architecture, ADRs, local setup, troubleshooting) is consistent with the code.

**Critical finding:** The **PHP Redis client is missing** in the app image. `config/database.php` defaults to `REDIS_CLIENT=phpredis`, but the Dockerfile does not install the `phpredis` PECL extension. As a result, the readiness check’s Redis ping will fail at runtime in Docker, and any use of the Redis facade will throw. This must be fixed before considering M1 complete and before relying on Redis in M2.

**Other gaps:** The **app** service has no Docker healthcheck (only nginx has one). The **tests/Unit** directory does not exist (PHPUnit references it; the suite is empty). The **.dockerignore** excludes `tests` and `phpunit.xml`, so a built image does not contain tests—acceptable for the current “bind mount + exec” workflow but relevant for any CI that runs tests inside the built image.

**Verdict:** The project is **READY WITH FIXES** for Milestone 2. Address the Redis PHP client (Dockerfile or Predis), then proceed with data modeling, migrations, Eloquent models, repository boundaries, and first operational endpoints.

---

## 2. What is solid

- **Docker Compose:** All five services (nginx, app, mysql, mongo, redis) are defined with correct ports, volumes for persistence, and `depends_on` with `condition: service_healthy` for mysql, mongo, redis so the app starts only after dependencies are ready.
- **Dockerfile (PHP):** Based on `php:8.2-fpm`, installs system deps (git, unzip, curl, libzip-dev, etc.), `pdo_mysql`, `zip`, and the MongoDB PECL extension. Composer 2 is available. Suitable base for Laravel + MySQL + Mongo.
- **Nginx:** `default.conf` correctly points root to `/var/www/public`, passes PHP to `app:9000`, and uses `try_files` for front controller. No unnecessary complexity.
- **Laravel foundation:** Fresh Laravel 10 install; routes live in `routes/api.php` and are mounted with prefix `api` and `api` middleware via `RouteServiceProvider`. No web UI; API-only as intended.
- **Health endpoint:** `GET /api/health` returns JSON with `status`, `service`, `timestamp`; controller is single-action, `declare(strict_types=1)`. No dependency checks, as expected for liveness.
- **Readiness endpoint:** `GET /api/ready` uses `ReadinessChecker` to probe MySQL, MongoDB, and Redis; returns 200 when all ok, 503 when any check fails; response shape includes `status`, `service`, `timestamp`, and `checks` (mysql, mongo, redis) with `status`, `latency_ms`, `error`. Never throws; failures are captured in the payload.
- **Config:** `config/database.php` defines `mysql` (default), `mongodb` (DSN built from env), and `redis` (default + cache). `.env.example` documents `DB_*`, `MONGO_DB_*`, `REDIS_*`, and keeps `CACHE_DRIVER=file`, `QUEUE_CONNECTION=sync` for M1.
- **MongoDB:** Package `mongodb/laravel-mongodb` is present; `ReadinessChecker` uses the native `MongoDB\Driver\Manager` for ping and builds DSN from config/env, so readiness does not depend on Eloquent/Mongo models.
- **Makefile:** Targets for `up`, `down`, `build`, `logs`, `bash`, `test`, `migrate`, `fresh`, `key`, `install`, `ready`, `health`, `doctor`. Aligns with README and supports a docker-first workflow.
- **Tests:** Feature tests for health and ready (structure, status codes, 200 when all ok, 503 when degraded via mocked `ReadinessChecker`). Integration-style tests for MySQL (`SELECT 1`) and MongoDB (connection resolve + optional native ping with skip if unreachable). Tests use `phpunit.xml` env (DB_HOST=mysql, etc.), so they assume the Docker network when hitting real services.
- **Documentation:** README has quick start, endpoint descriptions, Make targets, ports, troubleshooting. `docs/00-overview.md`, `01-architecture/` (context, data stores, folder structure, ID conventions), `02-dev/` (local setup, tests, troubleshooting), `04-decisions/` (ADR-0001 Docker-first, ADR-0002 dual DB), `contracts/README.md`, and `diagrams/system.mmd` are present and consistent with the implementation.
- **Architecture scaffolding:** `app/Actions`, `app/DTO`, `app/Domain`, `app/Repositories/MySQL`, `app/Repositories/Mongo`, `app/Services`, `app/Support` exist with `.gitkeep` and READMEs describing purpose. No business logic yet; ready for M2.
- **Migrations:** Default Laravel migrations (users, password_reset_tokens, failed_jobs, personal_access_tokens, jobs) are present. No custom M1 tables; appropriate for “fresh Laravel” scope.

---

## 3. What is incomplete or weak

- **Redis PHP client:** The app expects `phpredis` (Laravel default) but the Dockerfile does not install the `redis` PECL extension. So in the running container, `Redis::connection()->ping()` in `ReadinessChecker` will fail (driver not available). Fix: add `pecl install redis && docker-php-ext-enable redis` in the Dockerfile, or add `predis/predis` and set `REDIS_CLIENT=predis` (and document in `.env.example`).
- **App container healthcheck:** Only **nginx** has a healthcheck (wget to `http://localhost/api/health`). The **app** service has none. For Compose-based local dev this is acceptable (nginx is the entry point), but for orchestration that might treat “app” as the main service, adding a healthcheck to the app (e.g. curl to an internal health URL or php-fpm ping) would make behaviour explicit.
- **tests/Unit:** Referenced in `phpunit.xml` but the directory **does not exist**. The Unit suite runs with zero tests. No impact on current feature/integration tests, but the layout suggests unit tests were planned; creating `tests/Unit` (and optionally a placeholder or first unit test) would avoid confusion and make CI behaviour clear.
- **.dockerignore:** Excludes `tests`, `phpunit.xml`, and `.env*`. So a built image does not contain test code. Current workflow (“bind mount repo + exec test”) is fine; any pipeline that builds the image and then runs tests inside that image would not see tests unless the image build is changed or tests are mounted.
- **Duplicate DSN logic:** `ReadinessChecker::buildMongoDsn()` and `MongoConnectivityTest::buildMongoDsn()` duplicate DSN construction. The app already has `config('database.connections.mongodb.dsn')` built in `config/database.php`. Centralising on config (and optionally a small helper) would reduce drift.
- **Determinism of integration tests:** `MySqlConnectivityTest` and `MongoConnectivityTest` depend on real services (DB_HOST=mysql, etc.). If the stack is not up or network differs, MySQL tests fail; Mongo test skips. Not wrong, but the test doc could state explicitly that the full test suite expects the Docker stack to be running.
- **REDIS_CLIENT not in .env.example:** Default in code is `phpredis`. If the fix is to use Predis, `.env.example` should set `REDIS_CLIENT=predis` and the Dockerfile need not change; if the fix is to add phpredis, documenting `REDIS_CLIENT=phpredis` (optional) in `.env.example` would keep intent clear.

---

## 4. Milestone 1 checklist assessment

| Item | Status | Notes |
|------|--------|------|
| Fresh Laravel setup | **DONE** | Laravel 10, default structure, Sanctum, Tinker, no extra app code beyond health/ready. |
| Docker-first local stack | **DONE** | Compose with nginx, app, mysql, mongo, redis; app depends on healthy DBs. |
| nginx + php-fpm wiring | **DONE** | Nginx forwards to app:9000; root and try_files correct. |
| MySQL connection | **DONE** | Default connection in config; migrations run; readiness and test cover it. |
| MongoDB connection | **DONE** | Config + mongodb/laravel-mongodb; readiness uses native driver for ping. |
| Redis connection | **RISKY** | Config and container exist; PHP Redis client (phpredis) not in image; readiness will fail in Docker until fixed. |
| /api/health liveness | **DONE** | Returns 200 + JSON; tested. |
| /api/ready readiness | **DONE** | Uses ReadinessChecker; 200/503; structure and status tested (including with mocks). |
| Docker healthchecks | **PARTIAL** | mysql, mongo, redis, nginx have healthchecks; app does not. |
| Initial automated tests | **PARTIAL** | Feature tests for health, ready, MySQL, Mongo; Unit suite/dir missing. |
| Docs structure | **DONE** | README, docs/ overview, architecture, dev, decisions, contracts, diagram. |
| Architecture scaffolding | **DONE** | Actions, DTO, Domain, Repositories (MySQL/Mongo), Services, Support with READMEs. |
| Developer experience (Makefile / onboarding) | **DONE** | Makefile and README support up, install, key, migrate, test, health, ready, doctor. |
| Milestone closeout readiness | **PARTIAL** | Blocked by Redis PHP client; optional improvements: app healthcheck, tests/Unit. |

---

## 5. Technical risks before Milestone 2

1. **Redis unusable in Docker until client is fixed:** Any code or test that uses `Redis::` in the container will fail until phpredis is installed or Predis is used and configured.
2. **CI that runs tests in built image:** If CI builds the image and then runs `php artisan test` inside it (no bind mount), tests will be missing because of `.dockerignore`. Either add tests to the image for that path or keep tests only on the host/runner with bind mount.
3. **No dedicated test database:** `phpunit.xml` uses the same `DB_DATABASE=planner` as local. For M2, migrations and seed data may make tests non-deterministic; consider a dedicated `planner_test` (or in-memory SQLite for unit/feature) and document in test docs.
4. **ReadinessChecker and config:** ReadinessChecker builds Mongo DSN via env in a fallback path; config already builds it. If someone changes only config and not env, behaviour could diverge; low risk but worth unifying on config.

---

## 6. Readiness for Milestone 2

**Verdict: READY WITH FIXES**

- **Reasoning:** The stack, Laravel setup, health/ready, config, and scaffolding are sufficient to start defining entities, migrations, Eloquent models, repositories, and first endpoints. The only **blocker** is the Redis PHP client: readiness and any future Redis usage will fail in the current image. Once that is fixed (Dockerfile or Predis + .env.example), the project is ready to:
  - Define core entities and migrations.
  - Introduce Eloquent models and repository interfaces.
  - Expose first operational endpoints.
  - Keep the Mongo historical layer as a prepared integration point without overusing it in M2.

Optional improvements (app healthcheck, tests/Unit directory, test DB strategy) can be done in parallel or shortly after starting M2.

---

## 7. Recommended next step plan

1. **Fix Redis in the app container**  
   Either add the `redis` PECL extension in the Dockerfile and keep `REDIS_CLIENT=phpredis`, or add `predis/predis` and set `REDIS_CLIENT=predis` in `.env.example`. Verify with `make up`, `make ready` (all checks ok).

2. **Define core entities**  
   From product/domain, list the first entities (e.g. Plan, Project, or equivalent). Document in `docs/01-architecture/` or an ADR if needed. No code yet.

3. **Create migrations**  
   Add Laravel migrations for the first MySQL tables (e.g. plans, related lookups). Keep naming and foreign keys consistent with `docs/01-architecture/03-id-conventions.md` (e.g. string IDs for cross-store references when needed later).

4. **Create Eloquent models**  
   Add models under `app/Models` (or as agreed with Domain layer). Use fillable, casts, and relationships. Keep domain logic out of models if you later move it to Domain/Actions.

5. **Define repository boundaries**  
   For each aggregate that needs persistence, add an interface (e.g. under `app/Contracts` or next to Repositories) and an implementation in `app/Repositories/MySQL`. Inject interfaces into Actions or controllers. Keep MongoDB repositories in `app/Repositories/Mongo` for historical/append-only use when needed.

6. **Implement first operational endpoints**  
   Add one or two read (and optionally write) endpoints (e.g. list plans, create plan). Use Actions that call repositories; controllers stay thin. Return JSON; consider DTOs for request/response if you already use that folder.

7. **Leave Mongo historical layer prepared**  
   Do not push core operational data to Mongo in M2 unless a clear requirement exists. Keep readiness and config; add a single “append event” or “store snapshot” use case only when needed, using `app/Repositories/Mongo` and the existing connection.

8. **Optional: Test DB and Unit suite**  
   Create `tests/Unit`; optionally add a test database (e.g. `planner_test`) and document in `docs/02-dev/02-running-tests.md` so M2 tests remain deterministic.

---

## 8. Suggested immediate actions

1. **Add Redis PHP client:** In `docker/php/Dockerfile`, after the mongodb extension, add:
   ```dockerfile
   RUN pecl install redis && docker-php-ext-enable redis
   ```
   Rebuild and run `make ready`; confirm all three checks (mysql, mongo, redis) are ok.  
   *Alternative:* Add `predis/predis` via Composer, set `REDIS_CLIENT=predis` in `.env.example`, and document that the image uses Predis (no PECL).

2. **Create `tests/Unit` directory** (and optionally a placeholder test or a first unit test for a helper) so the Unit suite exists and CI does not depend on a missing directory.

3. **Document test assumptions:** In `docs/02-dev/02-running-tests.md`, state that the full test suite (including MySQL/Mongo connectivity) expects the Docker stack to be running and uses the same DB host as the app (or document the test DB when introduced).

4. **Optional:** Add a healthcheck to the **app** service in `docker-compose.yml` (e.g. a simple curl to an internal endpoint or a php-fpm health script) so the app container’s health is explicit in orchestration.

After (1), the project is in a good state to start (2)–(7) of the next-step plan in order.
