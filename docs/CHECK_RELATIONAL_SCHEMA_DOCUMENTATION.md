# CHECK System – Relational Data Model Documentation

## 1. Overview

This document describes the **relational data model** used by the CHECK system for operational execution. The schema is implemented in Laravel migrations and stored in MySQL. Its purpose is to support organizational structure, task catalog, work planning, scheduling, task execution, and audit/evidence—without duplicating raw migration code.

**Important context:** CHECK uses a **dual-database architecture**:

| Store        | Technology        | Role                                      |
|-------------|-------------------|-------------------------------------------|
| Operational | MySQL (Laravel)   | Relational execution model (this schema)  |
| Historical  | MongoDB           | Ingestion and historical payload storage  |

Data originates from an external system called **Planner**, which sends structured models (JSON/BSON). Those models are stored historically in MongoDB and then **normalized** into this relational structure. The relational schema therefore represents the **operational execution model**: companies, locations, areas, tasks, work plans, scheduled slots, and execution assignments.

The relational schema supports:

- Organizational structure (companies, locations, areas)
- Task catalog (task groups, tasks, sub-tasks)
- Work planning (work plans, plan items, configs, shifts, slots)
- Scheduling (scheduled slots, plan shifts)
- Task execution (execution assignments, worker shift configs)
- Audit and attachments (status histories, polymorphic attachments)

---

## 2. Architectural Layers of the Schema

Tables are grouped by logical responsibility. The following subsections describe each layer.

### Supporting Catalogs

Reference tables used across the domain:

| Table               | Purpose |
|---------------------|--------|
| `roles`             | User roles (e.g. for access and membership) |
| `execution_states`  | Lifecycle states for execution (e.g. pending, in progress, completed) |
| `frequencies`       | Recurrence (e.g. daily, weekly), with optional monthly repetitions |
| `shifts`            | Shift definitions (name, duration in minutes) |
| `work_plan_types`   | Types of work plans (name, slug) |
| `intensities`       | Intensity levels (name, abbreviation) |
| `units_of_measure`  | Units for measure values (name, symbol) |

These are **reference/lookup tables**. They are shared by planning and execution and do not represent transactional facts. Some use soft deletes (`roles`, `execution_states`, `frequencies`) to allow logical retirement without breaking history.

---

### Organization Structure

Hierarchy and pivots:

| Table             | Purpose |
|-------------------|--------|
| `companies`       | Top-level organization |
| `locations`       | Sites or places under a company |
| `areas`           | Zones or areas within a location |
| `company_location`| Pivot: company ↔ location (many-to-many) |
| `location_area`   | Pivot: location ↔ area (many-to-many) |

**Hierarchy:** **Company → Location → Area**. Companies own work plans; plan items are tied to areas. The pivot tables `company_location` and `location_area` model the many-to-many relationships between these levels.

---

### Access & Membership

| Table                 | Purpose |
|-----------------------|--------|
| `users`               | System users; extended with `legacy_identifier`, `metadata`, and soft deletes |
| `company_memberships` | Links users to companies with a role |
| `roles`               | Role definitions (see Supporting Catalogs) |

**Multi-company membership:** A user can belong to multiple companies via `company_memberships`. Each membership has one `role_id` and one optional `company_id`. The unique constraint on `(user_id, role_id, company_id)` prevents duplicate membership entries. Role assignment is done through this table.

---

### Task Catalog

Reusable catalog of work to be planned and executed:

| Table          | Purpose |
|----------------|--------|
| `task_groups`  | Grouping of tasks (name, description) |
| `tasks`        | Tasks belonging to a task group (name, abbreviation, description) |
| `sub_tasks`    | Atomic work items (name, abbreviation, description, method) |
| `task_sub_task`| Pivot: task ↔ sub_task (many-to-many) |

**Tasks** and **sub_tasks** are **normalized and reusable** across plans. A task groups one or more sub-tasks; the same sub-task can be used in multiple tasks. Plan items reference `sub_task_id`, so planning is expressed in terms of sub-tasks with optional measure values and units.

---

### Work Planning

Work plans define the operational structure and how work is scheduled:

| Table                    | Purpose |
|--------------------------|--------|
| `work_plans`             | Plan header: company, type, name, execution window, source IDs (Planner/MongoDB) |
| `plan_items`             | Line items: work plan + area + sub_task + measure value + unit |
| `plan_item_task_configs` | Config per plan item: frequency, intensity, duration, times per week, corrective config |
| `plan_shifts`            | Shifts within a work plan (shift, sort order, optional assigned user, title hours/%) |
| `scheduled_slots`        | Concrete slots: link to plan_item_task_config + work_plan + plan_shift, day/time/duration |

**Chain:** **work_plan → plan_items → plan_item_task_configs → scheduled_slots**. A work plan has many plan items; each plan item can have multiple task configs (e.g. different frequencies); each config can have multiple scheduled slots. Shifts are applied through `plan_shifts`; `scheduled_slots` reference `plan_shift_id`, so slot timing is tied to a shift within the plan.

**Source tracking:** `work_plans` stores `source_document_id`, `source_ingestion_id`, and `source_snapshot_id` for traceability to Planner/MongoDB.

---

### Execution Layer

Represents real-world execution of scheduled work:

| Table                   | Purpose |
|-------------------------|--------|
| `execution_assignments` | One record per scheduled slot per date per worker: links to scheduled_slot, work_plan, worker (user), execution_state, scheduled_date, started_at, completed_at, observations |
| `worker_shift_configs`  | Per-user config: check-in time, module type (one row per user) |

**execution_assignments** represent the **actual scheduled work** for workers. Each row is a single assignment of a worker to a slot on a given date, with state and timestamps. The unique constraint on `(scheduled_slot_id, scheduled_date, worker_id)` ensures one assignment per slot/date/worker.

---

### Audit and Evidence

| Table             | Purpose |
|-------------------|--------|
| `attachments`     | Polymorphic: attachable_type + attachable_id; file_path, file_name, mime_type, disk |
| `status_histories`| Polymorphic: historizable_type + historizable_id; previous_state_id, new_state_id, changed_by, changed_at, comment |

**Attachments** are **polymorphic**: they can be linked to any entity (e.g. execution assignments) via `attachable_type` and `attachable_id`. **Status histories** record **state transitions** for any historizable entity (e.g. execution assignments), with previous/new execution state, user who changed it, and timestamp.

---

## 3. Core Domain Flow

Lifecycle from Planner to CHECK to execution:

1. **Planner** sends a structured model (JSON/BSON).
2. **CHECK** stores the raw/historical payload in **MongoDB**.
3. **CHECK** normalizes and writes **relational entities** in **MySQL**: companies, locations, areas, tasks, sub-tasks, work plans, plan items, plan_item_task_configs, plan_shifts, scheduled_slots.
4. **Schedules** are represented by `scheduled_slots` (and optionally derived execution dates).
5. **Execution assignments** are created (or updated) when work is assigned to workers for specific dates.
6. **Workers** perform tasks; state changes are recorded in `execution_assignments` (e.g. `execution_state_id`, `started_at`, `completed_at`).
7. **Status changes** are recorded in `status_histories`; **evidence** is stored via `attachments`.

This flow keeps **historical and ingestion data** in MongoDB and **operational execution** in the relational schema.

---

## 4. Key Relationships

Main relationships that model the operational structure:

| From                    | To                      | Relationship |
|-------------------------|-------------------------|--------------|
| `work_plans`            | `plan_items`            | One-to-many (work_plan_id) |
| `plan_items`            | `sub_tasks`             | Many-to-one (sub_task_id) |
| `plan_items`            | `areas`                 | Many-to-one (area_id) |
| `plan_item_task_configs`| `plan_items`            | Many-to-one (plan_item_id) |
| `scheduled_slots`       | `plan_item_task_configs`| Many-to-one (plan_item_task_config_id) |
| `scheduled_slots`       | `plan_shifts`           | Many-to-one (plan_shift_id) |
| `execution_assignments` | `scheduled_slots`       | Many-to-one (scheduled_slot_id) |
| `execution_assignments` | `work_plans`            | Many-to-one (work_plan_id) |
| `execution_assignments` | `users` (worker)        | Many-to-one (worker_id) |
| `execution_assignments` | `execution_states`      | Many-to-one (execution_state_id) |

Together, these link **plan structure** (work plan → plan items → configs → slots) to **execution** (assignments tied to slots, workers, and states).

---

## 5. Soft Delete Strategy

The system uses **soft deletes** consistently on core domain tables. Rationale:

- **Preserve operational history:** Deleted plans or assignments remain queryable for audit and reporting.
- **Avoid accidental data loss:** Logical delete reduces risk of breaking references.
- **Maintain referential integrity:** Foreign keys point to rows that still exist; restrict/null rules remain valid.
- **Audit and recovery:** Soft-deleted rows can be inspected or restored if needed.

**Tables using soft deletes:**  
`roles`, `execution_states`, `frequencies`, `users` (CHECK extension), `company_memberships`, `task_groups`, `tasks`, `sub_tasks`, `work_plans`, `plan_items`, `plan_item_task_configs`, `plan_shifts`, `scheduled_slots`, `execution_assignments`, `attachments`.

Reference tables such as `shifts`, `work_plan_types`, `intensities`, `units_of_measure` do not use soft deletes in the current schema. Pivot `task_sub_task` and execution-support table `worker_shift_configs` do not use soft deletes. `status_histories` is append-only and does not use soft deletes.

---

## 6. Indexing Strategy

Indexes are used to support common query patterns.

**execution_assignments**

- **Worker daily schedules:** `(worker_id, scheduled_date)` and `(worker_id, scheduled_date, execution_state_id)` for listing a worker’s assignments by day and filtering by state.
- **Plan and date:** `(work_plan_id, scheduled_date)` for plan-level execution views.
- **Slot and date:** `(scheduled_slot_id, scheduled_date)` for slot-based reporting.
- **State and soft delete:** `execution_state_id`, `deleted_at` for filtering and safe soft-delete queries.

**scheduled_slots**

- **By config and plan:** `(plan_item_task_config_id, work_plan_id)` for slot lookup from plan item configs.
- **By plan and day:** `(work_plan_id, day_of_week)` for generating or querying slots by weekday.
- **Foreign keys and soft delete:** `plan_item_task_config_id`, `work_plan_id`, `deleted_at` for joins and filtering.

**plan_items**

- **By work plan:** `work_plan_id` for listing items of a plan.
- **By plan and area / plan and sub_task:** `(work_plan_id, area_id)` and `(work_plan_id, sub_task_id)` for plan generation and task/area lookup.
- **Soft delete:** `deleted_at` for active-item queries.

These indexes target **worker daily schedules**, **plan generation**, and **task/slot lookup** performance.

---

## 7. Design Principles

Architectural principles applied in the schema:

- **Normalized relational structure:** Entities (companies, tasks, sub_tasks, areas, etc.) are normalized; planning and execution reference these entities rather than duplicating data.
- **Separation of planning and execution:** Planning is captured in work_plans, plan_items, plan_item_task_configs, plan_shifts, and scheduled_slots; execution is captured in execution_assignments and worker_shift_configs, with clear FKs from execution to planning.
- **Soft delete policy:** Core domain tables use soft deletes to preserve history and integrity while supporting “removal” from active use.
- **Polymorphic attachments:** A single `attachments` table serves multiple entity types via `attachable_type` and `attachable_id`.
- **Event/history tracking:** `status_histories` provides a polymorphic audit trail of state changes (e.g. execution state) with user and timestamp.
- **Compatibility with MongoDB ingestion layer:** Work plans carry `source_document_id`, `source_ingestion_id`, and `source_snapshot_id`, so the relational model stays traceable to Planner and MongoDB without storing the full payload in MySQL.

---

## 8. Summary

The relational schema is the **operational backbone** of the CHECK system. It holds organizational structure, task catalog, work plans, scheduled slots, and execution assignments in MySQL, while historical and ingestion data remain in MongoDB.

The design supports:

- **Scalable planning:** Reusable task catalog and normalized plan items and configs.
- **Flexible scheduling:** Slots and plan shifts allow time-of-week and shift-based scheduling.
- **Worker execution tracking:** Execution assignments and worker_shift_configs model who does what and when, with state and timestamps.
- **Audit-ready operations:** Soft deletes, status_histories, and polymorphic attachments enable traceability and evidence storage without altering the core transactional model.
