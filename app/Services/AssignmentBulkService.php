<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Assignment;
use App\Models\Operator;
use App\Models\Planning;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkModule;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sincronización masiva por rango de fechas (import / ayuda a planificación).
 *
 * - **Bulk:** `task_id` = `tasks.id` (padre), `sub_task_id` = null, `source = bulk`. No es el
 *   modelo Tetris; no debe pisar filas `source = manual`.
 * - **Manual (Tetris):** {@see AssignmentService} — `sub_task_id` operativo, `source = manual`.
 * - La columna `source` delimita el borrado al cerrar sync: solo se soft-eliminan asignaciones
 *   bulk del rango que no entran en el payload actual.
 */
class AssignmentBulkService
{
    public function __construct(
        private readonly PlanningSnapshotService $planningSnapshotService,
    ) {}

    /**
     * @param  array{date_from: string, date_to: string, assignments: array<int, array<string, mixed>>}  $payload
     * @return array{processed: int, created: int, updated: int, deleted: int}
     */
    public function sync(array $payload): array
    {
        $companyId = $this->tenantCompanyId();
        $rangeStart = Carbon::parse((string) $payload['date_from'])->toDateString();
        $rangeEnd = Carbon::parse((string) $payload['date_to'])->toDateString();
        /** @var array<int, array<string, mixed>> $rows */
        $rows = $payload['assignments'];

        $result = DB::transaction(function () use ($companyId, $rangeStart, $rangeEnd, $rows) {
            $this->validateRows($companyId, $rows, $rangeStart, $rangeEnd);

            /** @var EloquentCollection<int, Assignment> $existing */
            $existing = Assignment::withTrashed()
                ->where('company_id', $companyId)
                ->whereBetween('scheduled_date', [$rangeStart, $rangeEnd])
                ->get();

            $byId = $existing->keyBy('id');
            $byNatural = $this->buildNaturalKeyMap($existing);

            $processedIds = [];
            $created = 0;
            $updated = 0;

            foreach ($rows as $row) {
                $taskId = (int) $row['task_id'];
                $scheduledDate = Carbon::parse((string) $row['scheduled_date'])->toDateString();
                $operatorId = (int) $row['operator_id'];
                $workModuleId = array_key_exists('work_module_id', $row) && $row['work_module_id'] !== null
                    ? (int) $row['work_module_id']
                    : null;

                if (array_key_exists('id', $row) && $row['id'] !== null) {
                    $id = (int) $row['id'];
                    $model = $byId->get($id);
                    if ($model === null) {
                        throw ValidationException::withMessages([
                            'assignments' => ['One or more assignment ids are invalid for this company or date range.'],
                        ]);
                    }
                    if ((int) $model->task_id !== $taskId || $model->scheduled_date->format('Y-m-d') !== $scheduledDate) {
                        throw ValidationException::withMessages([
                            'assignments' => ['assignment id does not match task_id / scheduled_date (bulk uses parent task_id).'],
                        ]);
                    }
                    if ($model->source !== Assignment::SOURCE_BULK) {
                        throw ValidationException::withMessages([
                            'assignment' => ['Bulk sync cannot modify manual assignments.'],
                        ]);
                    }
                    if ($model->trashed()) {
                        $model->restore();
                    }
                    $model->forceFill([
                        'sub_task_id' => null,
                        'source' => Assignment::SOURCE_BULK,
                        'operator_id' => $operatorId,
                        'work_module_id' => $workModuleId,
                    ])->save();
                    $updated++;
                    $byNatural[$this->naturalKeyForAssignmentRow(
                        (int) $model->task_id,
                        $model->sub_task_id !== null ? (int) $model->sub_task_id : null,
                        $model->scheduled_date->format('Y-m-d'),
                    )] = $model;
                } else {
                    $naturalKey = $this->naturalKeyForAssignmentRow($taskId, null, $scheduledDate);
                    $model = $byNatural[$naturalKey] ?? null;
                    if ($model === null) {
                        $model = Assignment::query()->create([
                            'company_id' => $companyId,
                            'task_id' => $taskId,
                            'sub_task_id' => null,
                            'source' => Assignment::SOURCE_BULK,
                            'scheduled_date' => $scheduledDate,
                            'operator_id' => $operatorId,
                            'work_module_id' => $workModuleId,
                        ]);
                        $byId->put($model->id, $model);
                        $byNatural[$naturalKey] = $model;
                        $created++;
                    } else {
                        if ($model->source !== Assignment::SOURCE_BULK) {
                            throw ValidationException::withMessages([
                                'assignment' => ['Bulk sync cannot modify manual assignments.'],
                            ]);
                        }
                        if ($model->trashed()) {
                            $model->restore();
                        }
                        $model->forceFill([
                            'sub_task_id' => null,
                            'source' => Assignment::SOURCE_BULK,
                            'operator_id' => $operatorId,
                            'work_module_id' => $workModuleId,
                        ])->save();
                        $updated++;
                        $byId->put($model->id, $model);
                        $byNatural[$naturalKey] = $model;
                    }
                }

                $processedIds[] = $model->id;
            }

            $processedIds = array_values(array_unique($processedIds));

            $deleteQuery = Assignment::query()
                ->where('company_id', $companyId)
                ->where('source', Assignment::SOURCE_BULK)
                ->whereBetween('scheduled_date', [$rangeStart, $rangeEnd]);

            if ($processedIds !== []) {
                $deleteQuery->whereNotIn('id', $processedIds);
            }

            $toSoftDelete = $deleteQuery->get();

            $deleted = 0;
            foreach ($toSoftDelete as $assignment) {
                $assignment->delete();
                $deleted++;
            }

            return [
                'processed' => count($rows),
                'created' => $created,
                'updated' => $updated,
                'deleted' => $deleted,
            ];
        });

        $this->planningSnapshotService->saveSnapshotsAfterBulkSync($companyId, $rangeStart, $rangeEnd);

        return $result;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function validateRows(int $companyId, array $rows, string $rangeStart, string $rangeEnd): void
    {
        $taskIds = collect($rows)->pluck('task_id')->filter(static fn ($v) => $v !== null && $v !== '')->map(static fn ($v) => (int) $v)->unique()->values()->all();
        $operatorIds = collect($rows)->pluck('operator_id')->filter(static fn ($v) => $v !== null && $v !== '')->map(static fn ($v) => (int) $v)->unique()->values()->all();
        $moduleIds = collect($rows)->pluck('work_module_id')->filter(static fn ($v) => $v !== null && $v !== '')->map(static fn ($v) => (int) $v)->unique()->values()->all();

        $validTaskIds = $taskIds === []
            ? collect()
            : Task::query()->whereIn('id', $taskIds)->whereNull('deleted_at')->pluck('id')->flip();

        $validOperatorIds = $operatorIds === []
            ? collect()
            : Operator::query()
                ->forCompany($companyId)
                ->whereIn('id', $operatorIds)
                ->where('status', Operator::STATUS_ACTIVE)
                ->whereNull('deleted_at')
                ->pluck('id')
                ->flip();

        $modules = $moduleIds === []
            ? collect()
            : WorkModule::query()
                ->where('company_id', $companyId)
                ->whereIn('id', $moduleIds)
                ->whereNull('deleted_at')
                ->with('planning')
                ->get()
                ->keyBy('id');

        $seenPayloadIds = [];
        $seenNaturalKeys = [];

        foreach ($rows as $i => $row) {
            if (! is_array($row)) {
                throw ValidationException::withMessages([
                    "assignments.$i" => ['Each assignment must be an object.'],
                ]);
            }

            if (array_key_exists('sub_task_id', $row) && $row['sub_task_id'] !== null && $row['sub_task_id'] !== '') {
                throw ValidationException::withMessages([
                    "assignments.$i.sub_task_id" => ['Bulk assignments cannot include a sub_task_id.'],
                ]);
            }

            if (! array_key_exists('task_id', $row) || $row['task_id'] === null || $row['task_id'] === '') {
                throw ValidationException::withMessages([
                    "assignments.$i.task_id" => ['task_id is required.'],
                ]);
            }

            if (! array_key_exists('scheduled_date', $row) || $row['scheduled_date'] === null || $row['scheduled_date'] === '') {
                throw ValidationException::withMessages([
                    "assignments.$i.scheduled_date" => ['scheduled_date is required.'],
                ]);
            }

            $scheduledDate = Carbon::parse((string) $row['scheduled_date'])->toDateString();
            if ($scheduledDate < $rangeStart || $scheduledDate > $rangeEnd) {
                throw ValidationException::withMessages([
                    "assignments.$i.scheduled_date" => ['scheduled_date must be between date_from and date_to.'],
                ]);
            }

            $taskId = (int) $row['task_id'];
            if (! isset($validTaskIds[$taskId])) {
                throw ValidationException::withMessages([
                    "assignments.$i.task_id" => ['Invalid or inactive task.'],
                ]);
            }

            if (! array_key_exists('operator_id', $row) || $row['operator_id'] === null || $row['operator_id'] === '') {
                throw ValidationException::withMessages([
                    "assignments.$i.operator_id" => ['operator_id is required.'],
                ]);
            }

            $operatorId = (int) $row['operator_id'];
            if (! isset($validOperatorIds[$operatorId])) {
                throw ValidationException::withMessages([
                    "assignments.$i.operator_id" => ['Invalid, inactive, or foreign operator for this company.'],
                ]);
            }

            if (array_key_exists('work_module_id', $row) && $row['work_module_id'] !== null && $row['work_module_id'] !== '') {
                $mid = (int) $row['work_module_id'];
                $module = $modules->get($mid);
                if ($module === null) {
                    throw ValidationException::withMessages([
                        "assignments.$i.work_module_id" => ['Invalid work module for this company.'],
                    ]);
                }
                if ($module->scheduled_date->format('Y-m-d') !== $scheduledDate) {
                    throw ValidationException::withMessages([
                        "assignments.$i.work_module_id" => ['Work module scheduled_date must match assignment scheduled_date.'],
                    ]);
                }
                if ($module->planning_id !== null) {
                    $planning = $module->planning;
                    if ($planning instanceof Planning) {
                        if ($scheduledDate < $planning->date_from->format('Y-m-d')
                            || $scheduledDate > $planning->date_to->format('Y-m-d')) {
                            throw ValidationException::withMessages([
                                "assignments.$i.work_module_id" => ['Assignment date must fall within the work module planning date range.'],
                            ]);
                        }
                    }
                }
            }

            if (array_key_exists('id', $row) && $row['id'] !== null && $row['id'] !== '') {
                $payloadId = (int) $row['id'];
                if (isset($seenPayloadIds[$payloadId])) {
                    throw ValidationException::withMessages([
                        "assignments.$i.id" => ['Duplicate assignment id in payload.'],
                    ]);
                }
                $seenPayloadIds[$payloadId] = true;
            }

            $naturalKey = $this->naturalKeyForAssignmentRow($taskId, null, $scheduledDate);
            if (isset($seenNaturalKeys[$naturalKey])) {
                throw ValidationException::withMessages([
                    "assignments.$i.task_id" => ['Duplicate task_id and scheduled_date combination in payload (bulk task-level key).'],
                ]);
            }
            $seenNaturalKeys[$naturalKey] = true;
        }
    }

    /**
     * @param  EloquentCollection<int, Assignment>  $existing
     * @return array<string, Assignment>
     */
    private function buildNaturalKeyMap(EloquentCollection $existing): array
    {
        $map = [];
        foreach ($existing as $assignment) {
            $key = $this->naturalKeyForAssignmentRow(
                (int) $assignment->task_id,
                $assignment->sub_task_id !== null ? (int) $assignment->sub_task_id : null,
                $assignment->scheduled_date->format('Y-m-d'),
            );
            $current = $map[$key] ?? null;
            if ($current === null) {
                $map[$key] = $assignment;

                continue;
            }
            if ($current->trashed() && ! $assignment->trashed()) {
                $map[$key] = $assignment;
            }
        }

        return $map;
    }

    /**
     * Clave de deduplicación en sync: sub-tarea operativa si existe; si no, tarea padre (bulk).
     */
    private function naturalKeyForAssignmentRow(int $parentTaskId, ?int $subTaskId, string $scheduledDateYmd): string
    {
        if ($subTaskId !== null) {
            return 's:'.$subTaskId.'|'.$scheduledDateYmd;
        }

        return 't:'.$parentTaskId.'|'.$scheduledDateYmd;
    }

    private function tenantCompanyId(): int
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || $user->company_id === null) {
            throw new AuthorizationException('Company scope required.');
        }

        return (int) $user->company_id;
    }
}
