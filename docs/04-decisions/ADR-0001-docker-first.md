# ADR-0001: Docker-first development and deployment

## Status

Accepted (foundation milestone).

## Context

We need a reproducible environment so any developer can run the API without installing PHP, Composer, MySQL, MongoDB, or Redis on the host.

## Decision

- All runtime dependencies run inside Docker Compose: nginx, php-fpm (Laravel), MySQL 8, MongoDB 6, Redis 7.
- Bootstrap sequence: `docker compose up -d --build` then `composer install`, `key:generate`, `migrate` inside the app container.
- No requirement for host-installed PHP/Composer/DB for day-to-day development.

## Consequences

- Single-command startup after clone; consistent versions across machines.
- Host needs only Docker (and optionally Make). Slower file I/O on some hosts due to bind mounts; acceptable for this project.
