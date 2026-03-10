# Running tests

## Inside Docker (recommended)

From the repo root:

```bash
docker compose exec app php artisan test
```

Or with PHPUnit directly:

```bash
docker compose exec app ./vendor/bin/phpunit
```

## Test suites

- **Feature**: HTTP and integration (e.g. health endpoint, readiness, DB connectivity). Require the Docker stack to be running for MySQL/Mongo/Redis connectivity tests.
- **Unit**: Isolated unit tests (placeholder `SanityTest`; add domain/helper tests as needed).

## Database for tests

Tests use the same MySQL connection as the app by default (`config/database.php` and `phpunit.xml` env). For a dedicated test DB, set `DB_DATABASE=planner_test` in `phpunit.xml` and ensure the database exists (e.g. create it in MySQL or via a test bootstrap).
