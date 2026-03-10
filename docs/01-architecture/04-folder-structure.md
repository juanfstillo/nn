# Folder structure

## app/

| Folder | Purpose |
|--------|---------|
| **Actions** | Single-responsibility use cases (e.g. CreatePlan). Invoked from controllers or jobs. |
| **DTO** | Data Transfer Objects; immutable value objects for API and cross-layer data. |
| **Domain** | Domain entities, value objects, and business rules; framework-agnostic where possible. |
| **Repositories/MySQL** | Data access for MySQL (operational data). Implement interfaces; used by Actions. |
| **Repositories/Mongo** | Data access for MongoDB (historical/append-only). Used by Actions. |
| **Services** | Cross-cutting or external integrations (APIs, mail). Stateless; used by Actions or controllers. |
| **Support** | Shared helpers, macros, base classes. |

Controllers, Models, Http (middleware, requests) follow Laravel defaults. New business logic should live in Actions/Domain/Repositories rather than bloating controllers.
