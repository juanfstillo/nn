# Local setup (Docker-first)

## Steps

1. Clone the repo and `cd` into the project root.
2. Start the stack:
   ```bash
   docker compose up -d --build
   ```
3. Install dependencies and bootstrap Laravel:
   ```bash
   docker compose exec app composer install
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate
   ```
4. Verify:
   ```bash
   curl http://localhost:8088/api/health
   ```
   Expect: `{"status":"ok","service":"planner-api","timestamp":"..."}`.

## Ports

- **8088** – nginx (API)
- **3307** – MySQL
- **27018** – MongoDB
- **6380** – Redis

## Optional: Make

- `make up` / `make down` / `make build` – compose lifecycle
- `make install` / `make key` / `make migrate` – bootstrap
- `make test` – run tests inside the app container
- `make bash` – shell into app container
