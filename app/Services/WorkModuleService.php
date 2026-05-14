<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Assignment;
use App\Models\Operator;
use App\Models\Planning;
use App\Models\User;
use App\Models\WorkModule;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkModuleService
{
    public function __construct(
        private readonly PlanningSnapshotService $planningSnapshotService,
    ) {}

    /**
     * @param  array{scheduled_date?: string|null, date_from?: string|null, date_to?: string|null, operator_id?: int|null}  $filters
     * @return Collection<int, WorkModule>
     */
    public function list(array $filters): Collection
    {
        $query = $this->scopedQuery()->with('operator');

        if (! empty($filters['scheduled_date'])) {
            $query->whereDate('scheduled_date', $filters['scheduled_date']);
        }

        if (! empty($filters['date_from']) && ! empty($filters['date_to'])) {
            $query->whereBetween('scheduled_date', [$filters['date_from'], $filters['date_to']]);
        }

        if (array_key_exists('operator_id', $filters) && $filters['operator_id'] !== null) {
            $this->assertOperatorInTenant((int) $filters['operator_id']);
            $query->where('operator_id', $filters['operator_id']);
        }

        return $query
            ->orderBy('scheduled_date')
            ->orderBy('position')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): WorkModule
    {
        $companyId = $this->tenantCompanyId();
        $planningId = $data['planning_id'] ?? null;
        if ($planningId !== null) {
            $this->assertPlanningInTenant((int) $planningId);
        }

        return WorkModule::query()->create([
            'company_id' => $companyId,
            'functional_name' => $data['functional_name'] ?? null,
            'planning_id' => $planningId,
            'scheduled_date' => $data['scheduled_date'],
            'duration_hours' => $data['duration_hours'],
            'operator_id' => $data['operator_id'] ?? null,
            'position' => $data['position'] ?? 0,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $workModuleId, array $data): WorkModule
    {
        $module = $this->findForTenantOrFail($workModuleId);

        $this->assertNoDurationChangeWhenAssigned($module, $data);

        if (array_key_exists('planning_id', $data) && $data['planning_id'] !== null) {
            $this->assertPlanningInTenant((int) $data['planning_id']);
        }

        $module->fill($data);
        $module->save();

        $module->refresh()->load('operator');
        $this->planningSnapshotService->saveSnapshotIfWorkModuleLinked($module);

        return $module;
    }

    public function delete(int $workModuleId): void
    {
        $module = $this->findForTenantOrFail($workModuleId);

        if ($module->assignments()->whereNull('deleted_at')->exists()) {
            throw ValidationException::withMessages([
                'work_module' => ['Cannot delete a work module while it has active assignments.'],
            ]);
        }

        $module->delete();
        $this->planningSnapshotService->saveSnapshotIfWorkModuleLinked($module);
    }

    public function findForTenantOrFail(int $workModuleId): WorkModule
    {
        return $this->scopedQuery()
            ->whereKey($workModuleId)
            ->firstOrFail();
    }

    /**
     * Persiste el orden Tetris dentro del módulo: posiciones 0..n-1 según {@see $orderedAssignmentIds}.
     *
     * @param  list<int>  $orderedAssignmentIds
     */
    public function reorderAssignments(int $workModuleId, array $orderedAssignmentIds): void
    {
        $module = $this->findForTenantOrFail($workModuleId);

        DB::transaction(function () use ($module, $orderedAssignmentIds): void {
            $expected = Assignment::query()
                ->where('work_module_id', $module->id)
                ->where('company_id', $module->company_id)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->orderBy('id')
                ->pluck('id')
                ->map(static fn ($id) => (int) $id)
                ->sort()
                ->values()
                ->all();

            $incomingSorted = collect($orderedAssignmentIds)
                ->map(static fn ($id) => (int) $id)
                ->sort()
                ->values()
                ->all();

            if ($expected !== $incomingSorted) {
                throw ValidationException::withMessages([
                    'ordered_assignment_ids' => [
                        'The ordered list must contain every active assignment in this work module exactly once.',
                    ],
                ]);
            }

            foreach ($orderedAssignmentIds as $position => $assignmentId) {
                $updated = Assignment::query()
                    ->whereKey((int) $assignmentId)
                    ->where('work_module_id', $module->id)
                    ->where('company_id', $module->company_id)
                    ->whereNull('deleted_at')
                    ->update(['position' => (int) $position]);

                if ($updated !== 1) {
                    throw ValidationException::withMessages([
                        'ordered_assignment_ids' => ['One or more assignment ids are invalid for this work module.'],
                    ]);
                }
            }
        });

        $this->planningSnapshotService->saveSnapshotIfWorkModuleLinked($module);
    }

    /**
     * @param  array{functional_name: string, scheduled_date: string, duration_hours: int}  $data
     */
    public function createForPlanning(Planning $planning, array $data): WorkModule
    {
        if ($planning->company_id !== $this->tenantCompanyId()) {
            throw new AuthorizationException('Company scope required.');
        }

        return WorkModule::query()->create([
            'company_id' => $planning->company_id,
            'functional_name' => $data['functional_name'],
            'planning_id' => $planning->id,
            'scheduled_date' => $data['scheduled_date'],
            'duration_hours' => $data['duration_hours'],
            'operator_id' => null,
            'position' => 0,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertNoDurationChangeWhenAssigned(WorkModule $module, array $data): void
    {
        if (! array_key_exists('duration_hours', $data)) {
            return;
        }

        if ($module->assignments()->exists()) {
            throw ValidationException::withMessages([
                'duration_hours' => ['Cannot change duration while assignments exist.'],
            ]);
        }
    }

    private function assertOperatorInTenant(int $operatorId): void
    {
        Operator::query()
            ->forCompany($this->tenantCompanyId())
            ->whereKey($operatorId)
            ->firstOrFail();
    }

    private function assertPlanningInTenant(int $planningId): void
    {
        Planning::query()
            ->forCompany($this->tenantCompanyId())
            ->whereKey($planningId)
            ->firstOrFail();
    }

    /**
     * @return Builder<WorkModule>
     */
    private function scopedQuery(): Builder
    {
        return WorkModule::query()->forCompany($this->tenantCompanyId());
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
