<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Assignment;
use App\Models\Operator;
use App\Models\SubTask;
use App\Models\User;
use App\Models\WorkModule;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Alta manual de assignments (Tetris): granularidad `sub_tasks` + `source = manual`.
 * Coexiste con {@see AssignmentBulkService} (tarea padre, `source = bulk`); el campo `source`
 * acota qué filas puede eliminar el sync masivo.
 */
class AssignmentService
{
    public function __construct(
        private readonly PlanningSnapshotService $planningSnapshotService,
    ) {}

    /**
     * @param  array{task_id: int, operator_id?: int|null}  $data
     *  task_id: id de fila en `sub_tasks` (catálogo operativo); se persiste en assignments.sub_task_id.
     *  assignments.task_id guarda solo el task padre (denormalizado / compatibilidad).
     */
    public function createForWorkModule(WorkModule $workModule, array $data): Assignment
    {
        $tenantId = $this->tenantCompanyId();
        if ((int) $workModule->company_id !== $tenantId) {
            throw new AuthorizationException('Company scope required.');
        }

        if (! array_key_exists('task_id', $data) || (int) $data['task_id'] <= 0) {
            throw ValidationException::withMessages([
                'task_id' => ['Manual assignments require a sub_task_id.'],
            ]);
        }

        $subTaskId = (int) $data['task_id'];
        $subTask = SubTask::query()
            ->whereNull('deleted_at')
            ->whereKey($subTaskId)
            ->whereHas('planItems', function ($q) use ($tenantId): void {
                $q->whereNull('deleted_at')
                    ->whereHas('workPlan', function ($q2) use ($tenantId): void {
                        $q2->where('company_id', $tenantId)->whereNull('deleted_at');
                    });
            })
            ->firstOrFail();

        $parentTask = $subTask->tasks()
            ->whereNull('tasks.deleted_at')
            ->orderBy('tasks.id')
            ->first();
        if ($parentTask === null) {
            throw ValidationException::withMessages([
                'task_id' => ['The selected catalog task is not linked to an assignable task.'],
            ]);
        }
        $parentTaskId = (int) $parentTask->id;

        if ($workModule->planning_id !== null) {
            $workModule->loadMissing('planning');
            $planning = $workModule->planning;
            if ($planning !== null) {
                $sd = $workModule->scheduled_date->format('Y-m-d');
                if ($sd < $planning->date_from->format('Y-m-d') || $sd > $planning->date_to->format('Y-m-d')) {
                    throw ValidationException::withMessages([
                        'work_module_id' => ['The work module date is outside the planning date range.'],
                    ]);
                }
            }
        }

        $scheduledDate = $workModule->scheduled_date->format('Y-m-d');

        $operatorId = array_key_exists('operator_id', $data) && $data['operator_id'] !== null
            ? (int) $data['operator_id']
            : null;
        if ($operatorId === null) {
            $workModule->loadMissing('planning');
            $operatorId = $workModule->planning?->operator_id !== null
                ? (int) $workModule->planning->operator_id
                : null;
        }
        if ($operatorId === null) {
            throw ValidationException::withMessages([
                'operator_id' => ['An operator is required (assign an operator to the planning or pass operator_id).'],
            ]);
        }

        $this->assertOperatorActiveForCompany($operatorId, $tenantId);

        $duplicate = Assignment::query()
            ->where('company_id', $workModule->company_id)
            ->where('sub_task_id', $subTaskId)
            ->whereDate('scheduled_date', $scheduledDate)
            ->whereNull('deleted_at')
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'task_id' => ['This sub-task is already assigned for this work module date.'],
            ]);
        }

        $assignment = Assignment::query()->create([
            'company_id' => $workModule->company_id,
            'work_module_id' => $workModule->id,
            'task_id' => $parentTaskId,
            'sub_task_id' => $subTaskId,
            'source' => Assignment::SOURCE_MANUAL,
            'scheduled_date' => $scheduledDate,
            'operator_id' => $operatorId,
        ]);

        $this->planningSnapshotService->saveSnapshotIfWorkModuleLinked($workModule);

        return $assignment;
    }

    private function assertOperatorActiveForCompany(int $operatorId, int $companyId): void
    {
        Operator::query()
            ->forCompany($companyId)
            ->whereKey($operatorId)
            ->where('status', Operator::STATUS_ACTIVE)
            ->whereNull('deleted_at')
            ->firstOrFail();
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
