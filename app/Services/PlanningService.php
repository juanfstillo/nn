<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Assignment;
use App\Models\Planning;
use App\Models\User;
use App\Models\WorkModule;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlanningService
{
    /**
     * @return Collection<int, Planning>
     */
    public function list(): Collection
    {
        return $this->scopedQuery()
            ->with(['operator', 'creator'])
            ->orderByDesc('date_from')
            ->orderByDesc('id')
            ->get();
    }

    public function findForTenantOrFail(int $planningId): Planning
    {
        return $this->scopedQuery()
            ->whereKey($planningId)
            ->firstOrFail();
    }

    public function loadFull(Planning $planning): Planning
    {
        if ($planning->company_id !== $this->tenantCompanyId()) {
            throw new AuthorizationException('Company scope required.');
        }

        $planning->load([
            'operator',
            'workModules' => function ($query) use ($planning) {
                $query->where('planning_id', $planning->id)
                    ->whereNull('deleted_at')
                    ->orderBy('scheduled_date')
                    ->orderBy('position')
                    ->orderBy('id');
            },
            'workModules.assignments' => function ($query) {
                $query->whereNull('deleted_at')
                    ->orderByRaw('(assignments.position IS NULL) ASC')
                    ->orderBy('assignments.position')
                    ->orderBy('assignments.id');
            },
            'workModules.assignments.subTask',
            'workModules.assignments.task',
        ]);

        $this->assertPlanningGraphConsistent($planning);

        return $planning;
    }

    /**
     * Invariantes del árbol `/full`: coherencia empresa/módulo/fecha; operador obligatorio salvo borradores.
     *
     * Plannings en {@see Planning} `draft` pueden tener assignments sin operador (p. ej. duplicate-week con
     * `copy_operators: false`). Estados operativos (p. ej. `active`) siguen exigiendo operador asignado.
     * No se eliminan assignments al borrar módulo: {@see WorkModuleService::delete} falla si aún existen.
     */
    private function assertPlanningGraphConsistent(Planning $planning): void
    {
        $operatorRequiredOnAssignments = $planning->status !== 'draft';

        foreach ($planning->workModules as $module) {
            if ((int) $module->planning_id !== (int) $planning->id) {
                throw ValidationException::withMessages([
                    'planning' => ['A work module is not linked to this planning.'],
                ]);
            }

            foreach ($module->assignments as $assignment) {
                if ((int) $assignment->company_id !== (int) $planning->company_id) {
                    throw ValidationException::withMessages([
                        'planning' => ['An assignment belongs to a different company.'],
                    ]);
                }
                if ($assignment->work_module_id === null || (int) $assignment->work_module_id !== (int) $module->id) {
                    throw ValidationException::withMessages([
                        'planning' => ['An assignment is not linked to its work module.'],
                    ]);
                }
                if ($assignment->scheduled_date->format('Y-m-d') !== $module->scheduled_date->format('Y-m-d')) {
                    throw ValidationException::withMessages([
                        'planning' => ['An assignment scheduled date does not match its work module.'],
                    ]);
                }
                if ($operatorRequiredOnAssignments && $assignment->operator_id === null) {
                    throw ValidationException::withMessages([
                        'planning' => ['An assignment is missing an operator.'],
                    ]);
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Planning
    {
        $companyId = $this->tenantCompanyId();
        /** @var User|null $user */
        $user = Auth::user();

        return Planning::query()->create([
            'company_id' => $companyId,
            'name' => $data['name'] ?? null,
            'date_from' => $data['date_from'],
            'date_to' => $data['date_to'],
            'status' => $data['status'] ?? 'draft',
            'operator_id' => $data['operator_id'] ?? null,
            'created_by' => $user?->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $planningId, array $data): Planning
    {
        $planning = $this->findForTenantOrFail($planningId);
        $this->assertStatusTransitionIntegrity($planning, $data);

        $planning->fill($data);
        $planning->save();

        return $planning->refresh()->load(['operator', 'creator']);
    }

    /**
     * draft = fase de construcción; non-draft = fase lista para ejecución.
     * En transición a non-draft, no puede haber assignments activos sin operador.
     *
     * @param  array<string, mixed>  $data
     */
    private function assertStatusTransitionIntegrity(Planning $planning, array $data): void
    {
        if (! array_key_exists('status', $data)) {
            return;
        }

        $nextStatus = $data['status'] !== null ? (string) $data['status'] : '';
        if ($nextStatus === '' || $nextStatus === 'draft') {
            return;
        }

        if ((string) $planning->status !== 'draft') {
            return;
        }

        $hasAssignmentsWithoutOperator = Assignment::query()
            ->whereNull('deleted_at')
            ->whereNull('operator_id')
            ->whereHas('workModule', function ($query) use ($planning): void {
                $query->whereNull('deleted_at')
                    ->where('planning_id', $planning->id);
            })
            ->exists();

        if (! $hasAssignmentsWithoutOperator) {
            return;
        }

        throw ValidationException::withMessages([
            'status' => ['Cannot transition planning to a non-draft status while assignments without operator exist.'],
        ]);
    }

    public function delete(int $planningId): void
    {
        $this->findForTenantOrFail($planningId)->delete();
    }

    public function assignOperator(Planning $planning, int $operatorId): Planning
    {
        if ($planning->company_id !== $this->tenantCompanyId()) {
            throw new AuthorizationException('Company scope required.');
        }

        $planning->operator_id = $operatorId;
        $planning->save();

        return $planning->refresh()->load(['operator', 'creator']);
    }

    public function duplicate(Planning $planning, string $newDateFrom, string $newDateTo): Planning
    {
        if ($planning->company_id !== $this->tenantCompanyId()) {
            throw new AuthorizationException('Company scope required.');
        }

        $planning->loadMissing([
            'workModules' => function ($query) {
                $query->whereNull('deleted_at')->orderBy('id');
            },
            'workModules.assignments' => function ($query) {
                $query->whereNull('deleted_at')
                    ->orderByRaw('(assignments.position IS NULL) ASC')
                    ->orderBy('assignments.position')
                    ->orderBy('assignments.id');
            },
        ]);

        $oldFrom = $planning->date_from->copy()->startOfDay();
        $oldTo = $planning->date_to->copy()->startOfDay();
        $newFrom = Carbon::parse($newDateFrom)->startOfDay();
        $newTo = Carbon::parse($newDateTo)->startOfDay();

        return DB::transaction(function () use ($planning, $oldFrom, $oldTo, $newFrom, $newTo) {
            /** @var User|null $user */
            $user = Auth::user();

            $copy = Planning::query()->create([
                'company_id' => $planning->company_id,
                'name' => $this->duplicatePlanningName($planning->name),
                'date_from' => $newFrom->toDateString(),
                'date_to' => $newTo->toDateString(),
                'status' => $planning->status,
                'operator_id' => $planning->operator_id,
                'created_by' => $user?->id,
            ]);

            foreach ($planning->workModules as $module) {
                $newModule = WorkModule::query()->create([
                    'company_id' => $module->company_id,
                    'functional_name' => $module->functional_name,
                    'planning_id' => $copy->id,
                    'scheduled_date' => $this->mapDateProportionally(
                        Carbon::parse($module->scheduled_date),
                        $oldFrom,
                        $oldTo,
                        $newFrom,
                        $newTo,
                    )->toDateString(),
                    'duration_hours' => $module->duration_hours,
                    'operator_id' => $module->operator_id,
                    'position' => $module->position,
                ]);

                foreach ($module->assignments as $assignment) {
                    Assignment::query()->create([
                        'company_id' => $assignment->company_id,
                        'work_module_id' => $newModule->id,
                        'position' => $assignment->position,
                        'task_id' => $assignment->task_id,
                        'sub_task_id' => $assignment->sub_task_id,
                        'frecuencia' => $assignment->frecuencia,
                        'duration_seconds' => $assignment->duration_seconds,
                        'source' => $assignment->source ?? Assignment::SOURCE_MANUAL,
                        'periodicity_type' => $assignment->periodicity_type,
                        'color_hex' => $assignment->color_hex,
                        'operator_id' => $assignment->operator_id,
                        'scheduled_date' => $this->mapDateProportionally(
                            Carbon::parse($assignment->scheduled_date),
                            $oldFrom,
                            $oldTo,
                            $newFrom,
                            $newTo,
                        )->toDateString(),
                    ]);
                }
            }

            return $copy->load(['operator', 'creator']);
        });
    }

    private function duplicatePlanningName(?string $name): ?string
    {
        if ($name === null || $name === '') {
            return null;
        }

        return $name.' (copy)';
    }

    private function mapDateProportionally(
        Carbon $oldDate,
        Carbon $oldFrom,
        Carbon $oldTo,
        Carbon $newFrom,
        Carbon $newTo,
    ): Carbon {
        $o0 = $oldFrom->copy()->startOfDay();
        $o1 = $oldTo->copy()->startOfDay();
        $n0 = $newFrom->copy()->startOfDay();
        $n1 = $newTo->copy()->startOfDay();
        $d = $oldDate->copy()->startOfDay();

        $oldSpan = max(1, $o0->diffInDays($o1));
        $newSpan = max(1, $n0->diffInDays($n1));

        $offset = $o0->diffInDays($d);
        if ($d->lt($o0)) {
            $offset = 0;
        } elseif ($d->gt($o1)) {
            $offset = $oldSpan;
        }

        $offset = max(0, min($oldSpan, $offset));
        $ratio = $oldSpan > 0 ? $offset / $oldSpan : 0.0;
        $newOffset = (int) round($ratio * $newSpan);

        return $n0->copy()->addDays($newOffset);
    }

    /**
     * @return Builder<Planning>
     */
    private function scopedQuery(): Builder
    {
        return Planning::query()->forCompany($this->tenantCompanyId());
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
