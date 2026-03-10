# High-level context and boundaries

## System boundary

- **planner-api**: Laravel application serving JSON API over HTTP.
- **Clients**: Any HTTP client (e.g. SPA, mobile). No Blade or server-rendered UI.

## Internal components

- **nginx**: Reverse proxy; forwards to php-fpm (app:9000).
- **app (php-fpm)**: Laravel runtime; all routes under `/api` (plus optional web redirect).
- **MySQL**: Default Laravel connection; operational and business data.
- **MongoDB**: Historical, append-only payloads (e.g. audit, events).
- **Redis**: Reserved for cache and queue in later milestones.

## Principles

- API-first: no Blade views; responses are JSON.
- Docker-first: single `docker compose up` (+ install/key/migrate) to run.
- Clear separation: Domain/Actions/Repositories structure prepared for growth.
