# Troubleshooting

## Ports already in use

If 8088, 3307, 27018, or 6380 are in use, change the host ports in `docker-compose.yml` (e.g. `"8089:80"` for nginx) and set `APP_URL` in `.env` to match.

## Permissions (Linux/Mac)

If the app container cannot write to `storage/` or `bootstrap/cache/`, ensure the project is not owned by root when using bind mounts. Run `composer install` and `artisan` commands inside the container (`docker compose exec app ...`).

## Composer install fails in container

- Ensure the app container has enough memory and the `vendor/` mount is writable.
- If you see class not found after adding a package, run `docker compose exec app composer dump-autoload`.

## Migrations fail (MySQL)

- Wait for MySQL to be healthy (compose healthcheck). First start can take 30+ seconds.
- Confirm `.env`: `DB_HOST=mysql`, `DB_DATABASE=planner`, `DB_USERNAME=planner`, `DB_PASSWORD=secret` (must match `MYSQL_*` in compose).
- Create the database manually if needed: `docker compose exec mysql mysql -u root -psecret -e "CREATE DATABASE IF NOT EXISTS planner;"`

## MongoDB connection errors

- Ensure the `mongodb` PHP extension is enabled in the app image (see `docker/php/Dockerfile`).
- Check `MONGO_DB_HOST=mongo`, `MONGO_DB_PORT=27017`, and that the mongo service is healthy.

## Redis connection errors

- Ensure the `redis` PECL extension is installed in the app image (see `docker/php/Dockerfile`).
- Set `REDIS_CLIENT=phpredis` in `.env` (default). Check `REDIS_HOST=redis`, `REDIS_PORT=6379`, and that the redis service is healthy.
