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

class AssignmentService
{
    public function __construct(
        private readonly PlanningSnapshotService $planningSnapshotService,
    ) {}

    /**
     * @param  array{task_id: int, operator_id?: int|null}  $data
     *  task_id: catalog id (sub_task.id); persisted as assignments.task_id (parent tasks.id)
     */
    public function createForWorkModule(WorkModule $workModule, array $data): Assignment
    {
        $tenantId = $this->tenantCompanyId();
        if ((int) $workModule->company_id !== $tenantId) {
            throw new AuthorizationException('Company scope required.');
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

        $parentTask = $subTask->tasks()->whereNull('tasks.deleted_at')->first();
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
            ->where('task_id', $parentTaskId)
            ->whereDate('scheduled_date', $scheduledDate)
            ->whereNull('deleted_at')
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'task_id' => ['This task is already assigned for this work module date.'],
            ]);
        }

        $assignment = Assignment::query()->create([
            'company_id' => $workModule->company_id,
            'work_module_id' => $workModule->id,
            'task_id' => $parentTaskId,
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
