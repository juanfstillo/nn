# Milestone 1 Closeout Report

**Project:** planner-api  
**Milestone:** 1 – Foundation  
**Date:** 2025-03-06

---

## Executive Summary

Milestone 1 delivers a **docker-first Laravel 10 API** with a stable runtime stack, health and readiness endpoints, dual-database wiring (MySQL + MongoDB), Redis support, automated tests, and documented architecture. No business logic or domain endpoints are included; the foundation is ready for data modeling, migrations, and first operational endpoints in Milestone 2.

---

## Implemented Infrastructure

- **Docker services:** nginx (reverse proxy), app (PHP-FPM 8.2), MySQL 8, MongoDB 6, Redis 7.
- **Runtime stack:** PHP 8.2-FPM with extensions: pdo_mysql, zip, mongodb (PECL), redis (PECL). Composer 2 in image.
- **Databases:** MySQL as default Laravel connection (operational data); MongoDB for historical/append-only payloads; both configured and tested.
- **Cache:** Redis configured with phpredis client; used by readiness check and available for cache/queue in later milestones.

---

## Application Foundation

- **Laravel structure:** Fresh Laravel 10; routes under `/api`; API-only (no Blade).
- **Health endpoint:** `GET /api/health` – liveness only; no external dependencies; always 200 when the app is running.
- **Readiness endpoint:** `GET /api/ready` – checks MySQL (SELECT 1), MongoDB (native ping), Redis (`Redis::connection()->ping()`); returns 200 when all OK, 503 when at least one fails; error messages truncated to 250 chars; `latency_ms` integer or null.
- **ReadinessChecker:** Service in `app/Services/ReadinessChecker.php`; never throws; structured JSON with status, service, timestamp, and checks per dependency.

---

## Testing

- **Feature tests:** Health endpoint (structure, status, timestamp); Ready endpoint (structure, 200 when all ok, 503 when degraded, with mocked ReadinessChecker); MySQL connectivity; MongoDB connectivity.
- **Integration:** MySQL and Mongo tests run against real services when the Docker stack is up (see `docs/02-dev/02-running-tests.md`).
- **Unit test placeholder:** `tests/Unit/SanityTest.php` – minimal assertion so the Unit suite is non-empty and CI/test tooling is stable.

---

## Documentation

- **README.md:** Quick start, API endpoints (health/ready), Make targets, ports, troubleshooting, links to docs.
- **docs/00-overview.md:** Purpose, scope, links to architecture and setup.
- **docs/01-architecture/:** Context and boundaries, data stores (MySQL/Mongo/Redis), folder structure, ID conventions.
- **docs/02-dev/:** Local setup, running tests, troubleshooting.
- **docs/04-decisions/:** ADR-0001 Docker-first, ADR-0002 dual DB (MySQL + Mongo).
- **docs/contracts/README.md:** Placeholder for contract-first schemas (plan import, etc.).

---

## Docker Healthchecks

| Service | Healthcheck | Rationale |
|--------|-------------|-----------|
| **mysql** | `mysqladmin ping -h localhost` | Standard way to verify MySQL is accepting connections. |
| **mongo** | `mongosh --eval "db.runCommand({ ping: 1 })"` | Native MongoDB ping command. |
| **redis** | `redis-cli ping` | Standard Redis liveness check. |
| **nginx** | `wget -q --spider http://localhost/api/health` | Hits the application via the proxy. We use **/api/health** (not /api/ready) so the nginx healthcheck does not depend on MySQL/Mongo/Redis; it only confirms that the app and proxy are responding. Readiness is for orchestration/load balancers that need dependency status. |

The **app** (PHP-FPM) container has no healthcheck; nginx is the entry point and its healthcheck suffices for Compose-based local and typical orchestration.

---

## What Milestone 1 Intentionally Does NOT Include

- Authentication / authorization
- Business or domain endpoints
- Data modeling, migrations beyond default Laravel, or Eloquent models for domain entities
- Plan import or any import pipeline
- Queues, job workers, or outbox pattern
- Frontend or server-rendered views

---

## Final Readiness Assessment

**MILESTONE 1 COMPLETE**

The system is ready for:

- Database modeling and Laravel migrations for core entities
- Eloquent models and repository patterns
- First operational endpoints (e.g. list/create plans) in Milestone 2

The foundation is stable: Docker stack, health/ready endpoints, Redis support (phpredis in image), tests (Feature + Unit placeholder), and documentation are aligned and verified.
