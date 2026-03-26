# Planner actions

- **`ImportPlannerPlanAction`** — import transaccional MySQL para `POST /api/plans/import` (tras JSON Schema v1 + `PlannerPayloadNormalizer` en el coordinador).

Invocado desde `App\Services\Planner\PlanImportCoordinator` (no directamente desde el controller).
