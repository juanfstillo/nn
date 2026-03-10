# Planner API – Overview

## Purpose

Backend-only API for the 8-week planner. Docker-first: all runtime (PHP, MySQL, MongoDB, Redis, nginx) runs in containers. No PHP/Composer/DB required on the host.

## Scope (foundation milestone)

- Docker Compose stack: nginx, php-fpm, MySQL 8, MongoDB 6, Redis 7
- Laravel 10.x API with health endpoint and dual-DB wiring
- Project scaffolding: Actions, DTO, Domain, Repositories, Services, Support
- Docs and ADRs for setup, architecture, and decisions

Out of scope for this milestone: auth, import, business features.

## Links

- [Architecture](01-architecture/01-context.md) – context and boundaries
- [Data stores](01-architecture/02-data-stores.md) – MySQL vs Mongo vs Redis
- [Local setup](02-dev/01-local-setup.md) – run and verify
- [API contracts (schemas)](contracts/README.md) – contract-first plan import (placeholders for JSON Schemas)
