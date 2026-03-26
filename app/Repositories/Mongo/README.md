# Repositories (Mongo)

Data access for historical append-only payloads in MongoDB. Implement document read/write; used by Actions for audit/history.

## Plan import + idempotency

- **`PlanImportHistoryRepository`** — colección `plan_import_history`: un documento por `Idempotency-Key` (índice único), con payload crudo, `checksum_sha256`, versión de schema, cuerpo de respuesta reproducible, `source_ingestion_id` si hubo import MySQL, y `status` (`completed` para resultados almacenados). Los **409** por conflicto de idempotencia no generan documento nuevo.
- Índice único: se crea de forma idempotente vía `ensureIndexes()` (llamado en cada import).
