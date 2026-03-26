# Planner API – Overview

## Purpose

Backend-only API for the 8-week planner. Docker-first: all runtime (PHP, MySQL, MongoDB, Redis, nginx) runs in containers. No PHP/Composer/DB required on the host.

## Scope by milestone

**Foundation (Milestone 1):**

- Docker Compose stack: nginx, php-fpm, MySQL 8, MongoDB 6, Redis 7
- Laravel API with health/readiness and dual-DB wiring
- Project scaffolding: Actions, DTO, Domain, Repositories, Services, Support
- Docs and ADRs for setup, architecture, and decisions

**Milestone 2 (current baseline):**

- Contract-first **`POST /api/plans/import`** (JSON Schema v1), normalisation, transactional MySQL import, Mongo history, idempotency, Sanctum Bearer auth for import
- See [Milestone 2 closeout](99-milestone-2-closeout.md) for a technical summary and accepted limitations

**Not in M2:** outbox/async ingestion, RBAC/tenant model, correlation-id tracing, OpenAPI as a maintained artefact (unless added later).

## Links

- [Architecture](01-architecture/01-context.md) – context and boundaries
- [Data stores](01-architecture/02-data-stores.md) – MySQL vs Mongo vs Redis
- [Local setup](02-dev/01-local-setup.md) – run and verify
- [API contracts (schemas)](contracts/README.md) – plan import schema, idempotency, errors
- [Milestone 2 closeout](99-milestone-2-closeout.md) – handoff and report
