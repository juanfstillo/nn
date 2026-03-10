# ID conventions and cross-storage linking

## Policy (foundation)

- **MySQL**: Use Laravel default auto-increment `id` (bigint) for primary keys. External references (e.g. to Mongo documents) can be stored as string (ULID recommended).
- **MongoDB**: Use string IDs (e.g. ULID) for documents that may be referenced from MySQL or other services. Enables consistent, sortable identifiers across stores.
- **Linking**: When MySQL entities reference Mongo documents (or vice versa), use a single string ID format (e.g. ULID) in both sides to avoid numeric/objectid mismatch.

## ULID (recommended for new cross-store IDs)

- Time-sortable, URL-safe, 26 characters.
- Use for: new MongoDB document IDs, external references from MySQL, correlation IDs.
- Implementation: to be added when first cross-store feature is implemented (out of foundation scope).

This doc will be extended when ID generation (e.g. ULID) is introduced in code.
