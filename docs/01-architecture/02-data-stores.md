# Data stores: MySQL vs Mongo vs Redis

## MySQL (default connection)

- **Role**: Operational and business data (users, plans, relations).
- **Laravel**: Default `DB_CONNECTION`; migrations, Eloquent, transactions.
- **Port**: 3307 on host (3306 in network).

## MongoDB

- **Role**: Historical, append-only payloads (e.g. event logs, snapshots).
- **Laravel**: Connection `mongodb` via `mongodb/laravel-mongodb`; used for document storage, not as primary transactional store.
- **Port**: 27018 on host (27017 in network).

## Redis

- **Role**: Cache and queue (to be used in later milestones).
- **Laravel**: Configured in `config/database.php` and `config/cache.php`; client `REDIS_CLIENT=phpredis` (PECL extension in Docker). Switch `CACHE_DRIVER` and `QUEUE_CONNECTION` when ready.
- **Port**: 6380 on host (6379 in network).
