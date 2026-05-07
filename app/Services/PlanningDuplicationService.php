<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Assignment;
use App\Models\Planning;
use App\Models\User;
use App\Models\WorkModule;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Duplicación semanal (u otro desplazamiento por rango) de un planning operativo.
 *
 * No es idempotente: cada POST crea un planning nuevo (mismo riesgo que {@see PlanningService::duplicate}).
 */
final class PlanningDuplicationService
{
    /**
     * @param  array{
     *     date_from?: string|null,
     *     date_to?: string|null,
     *     name?: string|null,
     *     copy_operators?: bool|null
     * }  $input
     */
    public function duplicateWeek(Planning $planning, array $input): Planning
    {
        if ($planning->company_id !== $this->tenantCompanyId()) {
            throw new AuthorizationException('Company scope required.');
        }

        $planning->loadMissing([
            'workModules' => function ($query) {
                $query->whereNull('deleted_at')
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
        ]);

        $oldFrom = $planning->date_from->copy()->startOfDay();
        $oldTo = $planning->date_to->copy()->startOfDay();

        $hasFrom = array_key_exists('date_from', $input) && $input['date_from'] !== null && $input['date_from'] !== '';
        $hasTo = array_key_exists('date_to', $input) && $input['date_to'] !== null && $input['date_to'] !== '';

        if ($hasFrom xor $hasTo) {
            throw ValidationException::withMessages([
                'date_from' => ['date_from and date_to must both be provided when overriding the range.'],
            ]);
        }

        if ($hasFrom && $hasTo) {
            $newFrom = Carbon::parse((string) $input['date_from'])->startOfDay();
            $newTo = Carbon::parse((string) $input['date_to'])->startOfDay();
        } else {
            $newFrom = $oldFrom->copy()->addDays(7);
            $newTo = $oldTo->copy()->addDays(7);
        }

        if ($newTo->lt($newFrom)) {
            throw ValidationException::withMessages([
                'date_to' => ['date_to must be on or after date_from.'],
            ]);
        }

        $copyOperators = array_key_exists('copy_operators', $input)
            ? (bool) $input['copy_operators']
            : true;

        $name = $this->resolveDuplicatedName($planning, $newFrom, $input);

        return DB::transaction(function () use (
            $planning,
            $oldFrom,
            $oldTo,
            $newFrom,
            $newTo,
            $copyOperators,
            $name,
        ): Planning {
            /** @var User|null $user */
            $user = Auth::user();

            $copy = Planning::query()->create([
                'company_id' => $planning->company_id,
                'name' => $name,
                'date_from' => $newFrom->toDateString(),
                'date_to' => $newTo->toDateString(),
                'status' => 'draft',
                'operator_id' => $copyOperators ? $planning->operator_id : null,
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
                    'operator_id' => $copyOperators ? $module->operator_id : null,
                    'position' => $module->position,
                ]);

                foreach ($module->assignments as $assignment) {
                    $mappedAssignmentDate = $this->mapDateProportionally(
                        Carbon::parse($assignment->scheduled_date),
                        $oldFrom,
                        $oldTo,
                        $newFrom,
                        $newTo,
                    )->startOfDay();

                    if (! $this->shouldCopyAssignmentForDuplicateWeek(
                        $assignment,
                        $mappedAssignmentDate,
                        $newFrom->copy()->startOfDay(),
                        $newTo->copy()->startOfDay(),
                    )) {
                        continue;
                    }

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
                        'operator_id' => $copyOperators ? $assignment->operator_id : null,
                        'scheduled_date' => $mappedAssignmentDate->toDateString(),
                        'status' => Assignment::STATUS_PENDING,
                    ]);
                }
            }

            return $copy->load(['operator', 'creator']);
        });
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function resolveDuplicatedName(Planning $planning, Carbon $newRangeStart, array $input): ?string
    {
        if (isset($input['name']) && is_string($input['name']) && trim($input['name']) !== '') {
            return trim($input['name']);
        }

        return $this->defaultWeeklyPlanningName($planning->name, $newRangeStart);
    }

    private function defaultWeeklyPlanningName(?string $originalName, Carbon $newRangeStart): ?string
    {
        if ($originalName === null || trim($originalName) === '') {
            return null;
        }

        return trim($originalName).' (weekly '.$newRangeStart->toDateString().')';
    }

    /**
     * Misma semántica que {@see PlanningService} (mapeo por índice de día dentro del rango).
     */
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
     * Filtra qué assignments se clonan en duplicate-week según periodicidad.
     *
     * - weekly / null: siempre copiar (equivale a semanal).
     * - biweekly: copiar solo si el desplazamiento en días entre la fecha original de la tarea
     *   ({@see Assignment::$scheduled_date}) y la fecha ya mapeada al rango destino es múltiplo de 14.
     *   Así +7 días al planning se omite; +14 con rango destino alineado vuelve a copiar.
     * - monthly: copiar solo si el rango destino [newFrom, newTo] contiene un día de calendario
     *   con el mismo día-del-mes que el origen y en o después del día original (primera ocurrencia
     *   “mensual” simple; no calendario lunar).
     *
     * Valores desconocidos en BD se tratan como weekly (copiar).
     */
    private function shouldCopyAssignmentForDuplicateWeek(
        Assignment $assignment,
        Carbon $mappedAssignmentDate,
        Carbon $newFrom,
        Carbon $newTo,
    ): bool {
        $raw = $assignment->periodicity_type;
        $type = $raw === null || $raw === '' ? Assignment::PERIODICITY_WEEKLY : $raw;

        if (! in_array($type, Assignment::PERIODICITY_TYPES, true)) {
            return true;
        }

        return match ($type) {
            Assignment::PERIODICITY_WEEKLY => true,
            Assignment::PERIODICITY_BIWEEKLY => $this->isBiweeklyDuplicateAllowed(
                Carbon::parse($assignment->scheduled_date)->startOfDay(),
                $mappedAssignmentDate,
            ),
            Assignment::PERIODICITY_MONTHLY => $this->monthlyTargetContainsOccurrence(
                Carbon::parse($assignment->scheduled_date)->startOfDay(),
                $newFrom,
                $newTo,
            ),
        };
    }

    /**
     * Biweekly: copiar solo si el desplazamiento en días entre la fecha original
     * ({@see Assignment::$scheduled_date} — misma semántica que el calendario del módulo)
     * y la fecha destino ya mapeada es múltiplo de 14 (incl. 0: mismo ancla en otro rango).
     */
    private function isBiweeklyDuplicateAllowed(Carbon $originScheduled, Carbon $mappedScheduled): bool
    {
        $delta = $originScheduled->diffInDays($mappedScheduled, false);

        return $delta === 0 || $delta % 14 === 0;
    }

    private function monthlyTargetContainsOccurrence(
        Carbon $originScheduled,
        Carbon $newFrom,
        Carbon $newTo,
    ): bool {
        $originDay = (int) $originScheduled->day;
        $cursor = $newFrom->copy()->startOfDay();
        $end = $newTo->copy()->startOfDay();

        while ($cursor->lte($end)) {
            if ((int) $cursor->day === $originDay && $cursor->gte($originScheduled)) {
                return true;
            }
            $cursor->addDay();
        }

        return false;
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
