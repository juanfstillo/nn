# Local environment: Docker, API, and React frontend

Technical reference for daily development. The Laravel API and optional React (Vite) SPA share one Docker Compose project.

## Architecture summary

- **API path:** Browser or clients reach Laravel through **nginx** (PHP-FPM to **`app`**). HTTP routes for the API live under **`/api`**.
- **SPA path:** The **`frontend`** service runs the Vite dev server. The browser loads the app from **port 5173**. By default, the SPA calls **`/api`** on the same origin as Vite; Vite’s dev server **proxies** those requests to **`nginx`** inside the Compose network.
- **Data services:** **mysql**, **mongo**, and **redis** are unchanged from the backend-only layout.

```
Browser → http://localhost:5173  →  Vite (frontend container)
              ↓ /api (relative)
         Vite proxy → http://nginx:80  →  Laravel (app + nginx)
```

For **host-only** `npm run dev` (no frontend container), the same proxy targets **`http://127.0.0.1:8088`** by default (host-published nginx port).

## Services involved

| Service    | Role |
|------------|------|
| `nginx`    | Serves Laravel `public/`, FastCGI to `app:9000`. |
| `app`      | PHP-FPM Laravel; project mounted at `/var/www`. |
| `mysql`    | MySQL 8. |
| `mongo`    | MongoDB 6. |
| `redis`    | Redis 7. |
| `frontend` | Node 22 Alpine; `npm run dev` (Vite), hot reload. |

Compose DNS names match **service names** (e.g. `nginx`, `app`). The frontend proxy must use **`http://nginx:80`** inside Docker, not `localhost`.

## Ports (host)

| Port  | Service / use |
|-------|------------------|
| **8088** | Laravel (nginx → 80). Base URL for API from the host. |
| **5173** | Vite dev server (fixed convention for this repo). |
| 3307 | MySQL |
| 27018 | MongoDB |
| 6380 | Redis |

## How the frontend reaches the backend

1. **`apiClient`** (`frontend/src/services/apiClient.js`) uses **`baseURL` `/api`** when **`VITE_API_URL`** is unset (recommended for local dev with the proxy).
2. **Vite** (`frontend/vite.config.js`) proxies **`/api`** to:
   - **`VITE_API_PROXY_TARGET`** if set (Compose sets **`http://nginx:80`** for the `frontend` service), or
   - **`http://127.0.0.1:8088`** when running Vite on the host.
3. If **`VITE_API_URL`** is set (e.g. `http://localhost:8088`), the browser calls the API **directly** at that origin + `/api`. Ensure CORS matches your auth model (`config/cors.php` currently allows `*` without credentials).

## Required and optional environment variables

### Backend (Laravel)

Copy **`.env.example`** → **`.env`**. Inside Docker, **`DB_HOST`**, **`MONGO_DB_HOST`**, and **`REDIS_HOST`** must stay as service names (**`mysql`**, **`mongo`**, **`redis`**). **`APP_URL`** should match how you open the API in the browser (default example: **`http://localhost:8088`**).

### Frontend (Vite)

| Variable | Scope | Purpose |
|----------|--------|---------|
| `VITE_API_URL` | Client (embedded at dev/build time) | Optional API origin **without** trailing slash and **without** `/api` suffix. Unset → use **`/api`** + proxy. |
| `VITE_API_PROXY_TARGET` | Vite (Node) only | Upstream for **`/api`** proxy. Compose sets **`http://nginx:80`**. |

Copy **`frontend/.env.example`** → **`frontend/.env`** only when you need overrides. Do not commit secrets.

## How to start the full stack

From the repository root:

```bash
docker compose up --build
```

- **Frontend:** http://localhost:5173  
- **API:** http://localhost:8088 (e.g. `GET http://localhost:8088/api/health`)

First time the **`frontend`** service runs, Compose creates the named volume **`frontend_node_modules`** so `node_modules` from the image is not wiped by the bind mount of `./frontend`.

## How to start the backend only

```bash
docker compose up nginx app mysql mongo redis
```

Use **`http://localhost:8088`** for API checks and tools (curl, Postman).

## How to start the frontend only

### In Docker (with API available)

`docker compose up frontend` still starts **`nginx`** (and transitively **`app`** and data services) because of **`depends_on`**. That is the intended minimum to use the SPA with a working API.

### On the host (Node on your machine)

```bash
cd frontend
npm ci
npm run dev
```

Requires the API reachable at **`http://127.0.0.1:8088`** (default proxy target), or set **`VITE_API_PROXY_TARGET`** / **`VITE_API_URL`** in **`frontend/.env`**.

## Daily development workflow

Use this as the team’s default checklist.

| Step | What to do |
|------|------------|
| **Open UI** | http://localhost:5173 |
| **Open API** | http://localhost:8088 — prefix routes with **`/api`** (e.g. `/api/health`) |
| **Rebuild images** | After **`docker/php/Dockerfile`**, **`frontend/Dockerfile`**, or base image changes: `docker compose build --no-cache` (or rebuild the affected service). |
| **Restart frontend** | After changing **`vite.config.js`**, **`frontend/.env`**, or Compose **`environment`** for Vite: `docker compose restart frontend` (or stop/start the service). Vite reads env at process start. |
| **`package.json` / lockfile changed** | Rebuild the frontend image so **`npm ci`** runs again: `docker compose build frontend` (or `--no-cache frontend`). If dependencies still look wrong, remove the **`frontend_node_modules`** volume and recreate. |
| **Env variables changed** | Backend: restart **`app`** (and **`nginx`** if only nginx-related). Frontend: restart **`frontend`** or restart host Vite. |
| **API calls fail first checks** | (1) `curl http://localhost:8088/api/health` from the host. (2) If using the proxy, confirm **`VITE_API_PROXY_TARGET`** is **`http://nginx:80`** inside the frontend container. (3) Confirm **`nginx`** and **`app`** are running. (4) If using **`VITE_API_URL`**, confirm origin and CORS/cookies. |

## Troubleshooting

- **Blank page or HMR stuck (Windows / Docker volumes):** `server.watch.usePolling` is enabled. Restart **`frontend`**; confirm `./frontend` is bind-mounted.
- **`EADDRINUSE` on 5173:** Free the port or change **three** places together: **`frontend/package.json`** (`--port`), **`frontend/vite.config.js`** (`server.port`), **`docker-compose.yml`** (`ports`).
- **502 from proxy:** PHP-FPM or Laravel not ready yet, or **`app`** down — wait and retry; check `docker compose logs app nginx`.
- **`npm ci` fails in image build:** Regenerate **`package-lock.json`** from **`frontend/`** on the host.

## Known limitations

- **Vite `preview`** and production static hosting are **not** described here; the integration targets **local dev** with the Vite dev server.
- **Port 5173** is a **project convention**; changing it requires aligned edits (see above).
- **`docker compose up frontend`** does **not** run the frontend in isolation; it pulls in the API stack via dependencies.
- **Sanctum / cookies:** If you later use cookie-based auth across origins, **`config/cors.php`** (`supports_credentials`, explicit origins) must be updated — the current `*` setup targets typical Bearer JSON flows.

## Conventions for future changes

- **New API base path:** Keep Laravel under **`/api`** or update **`apiClient`**, nginx, and this doc together.
- **New Compose services:** Prefer explicit **`depends_on`** and documented host ports in this file and **`.env.example`**.
- **Secrets:** Never commit **`.env`**; extend **`.env.example`** with placeholder keys only.
- **Frontend dependencies:** Prefer **`npm ci`** in **`frontend/Dockerfile`**; keep **`package-lock.json`** committed and in sync.

## Related repository files

| File | Role |
|------|------|
| `docker-compose.yml` | All services and **`frontend_node_modules`** volume |
| `docker/nginx/default.conf` | Laravel routing |
| `frontend/Dockerfile` | Node image, `npm ci` |
| `frontend/vite.config.js` | Host, port **5173**, proxy, polling |
| `frontend/package.json` | `dev` script (`--host 0.0.0.0 --port 5173`) |
| `frontend/.env.example` | Frontend env template |
| `frontend/.dockerignore` | Build context |
| `.env.example` | Laravel template |
