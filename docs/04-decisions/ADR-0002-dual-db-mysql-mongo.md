# ADR-0002: Dual database (MySQL + MongoDB)

## Status

Accepted (foundation milestone).

## Context

We need both relational operational data and a store for historical, append-only payloads (e.g. event logs, snapshots) without overloading the primary DB.

## Decision

- **MySQL**: Default Laravel connection; operational and business data (users, plans, etc.). Migrations, transactions, Eloquent.
- **MongoDB**: Second connection (`mongodb`); historical, append-only documents. Used via `mongodb/laravel-mongodb` and the MongoDB PECL extension.
- **Redis**: Reserved for cache and queue in later milestones.

## Consequences

- Two stores to operate and back up; clear separation of concerns.
- Cross-store references use string IDs (e.g. ULID) as per [03-id-conventions.md](../01-architecture/03-id-conventions.md).
