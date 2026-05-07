<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Assignment;
use App\Models\Operator;
use App\Models\Planning;
use App\Models\WorkModule;
use App\Support\AssignmentTetrisColor;

/**
 * Serializa un planning cargado (loadFull) a array para persistencia en Mongo.
 * Misma forma que expone PlanningFullResource vía API, sin depender de JsonResource.
 *
 * {@see self::SNAPSHOT_SCHEMA_VERSION} documenta el contrato de assignments enriquecido;
 * documentos Mongo antiguos pueden carecer de esta clave o usar versión anterior (solo lectura).
 */
final class PlanningSnapshotMapper
{
    /**
     * Versión del documento snapshot/API: assignments incluyen identidad operativa explícita
     * (sub_task_id, task_id padre, task_name, scheduled_date, work_module_id) y snapshot Tetris
     * (tiempoPorVez, frecuencia, position, periodicity_type, color); work_modules incluyen position y functional_name.
     */
    public const SNAPSHOT_SCHEMA_VERSION = 6;

    /**
     * @return array<string, mixed>
     */
    public function map(Planning $planning): array
    {
        return [
            'id' => $planning->id,
            'schema_version' => self::SNAPSHOT_SCHEMA_VERSION,
            'date_from' => $planning->date_from?->toDateString(),
            'date_to' => $planning->date_to?->toDateString(),
            'operator' => $planning->relationLoaded('operator') && $planning->operator !== null
                ? $this->mapOperator($planning->operator)
                : null,
            'work_modules' => $planning->relationLoaded('workModules')
                ? $this->mapWorkModules($planning)
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapOperator(Operator $operator): array
    {
        return [
            'id' => $operator->id,
            'company_id' => $operator->company_id,
            'name' => $operator->name,
            'email' => $operator->email,
            'dni' => $operator->dni,
            'phone' => $operator->phone,
            'status' => $operator->status,
            'created_at' => $operator->created_at?->toIso8601String(),
            'updated_at' => $operator->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function mapWorkModules(Planning $planning): array
    {
        return $planning->workModules->map(function (WorkModule $module) {
            return [
                'id' => $module->id,
                'functional_name' => $module->functional_name,
                'scheduled_date' => $module->scheduled_date?->format('Y-m-d'),
                'duration_hours' => $module->duration_hours,
                'position' => $module->position,
                'operator_id' => $module->operator_id,
                'assignments' => $module->relationLoaded('assignments')
                    ? $module->assignments
                        ->filter(static function (Assignment $assignment) use ($module) {
                            return (int) $assignment->work_module_id === (int) $module->id
                                && $assignment->scheduled_date->format('Y-m-d') === $module->scheduled_date->format('Y-m-d');
                        })
                        ->sort(static function (Assignment $a, Assignment $b): int {
                            $aNull = $a->position === null;
                            $bNull = $b->position === null;
                            if ($aNull !== $bNull) {
                                return $aNull <=> $bNull;
                            }
                            if ($aNull && $bNull) {
                                return $a->id <=> $b->id;
                            }
                            $c = ((int) $a->position) <=> ((int) $b->position);

                            return $c !== 0 ? $c : $a->id <=> $b->id;
                        })
                        ->values()
                        ->map(fn (Assignment $assignment) => $this->mapAssignment($assignment))
                        ->all()
                    : [],
            ];
        })->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function mapAssignment(Assignment $assignment): array
    {
        $sub = $assignment->relationLoaded('subTask') ? $assignment->subTask : null;
        // Legacy bulk (source=bulk): sub_task_id null — sin unidad Tetris; reconstrucción usa solo task_id / task_name padre.
        $parentTask = $assignment->relationLoaded('task') ? $assignment->task : null;

        return [
            'id' => $assignment->id,
            'task_id' => $assignment->task_id,
            'sub_task_id' => $assignment->sub_task_id,
            'task_name' => $parentTask?->name,
            'sub_task_name' => $sub?->name,
            'scheduled_date' => $assignment->scheduled_date?->format('Y-m-d'),
            'work_module_id' => $assignment->work_module_id !== null ? (int) $assignment->work_module_id : null,
            // Snapshot persistido al crear (manual) o null en bulk/legado — 0 = sin dato conocido.
            'tiempoPorVez' => $assignment->duration_seconds !== null ? (int) $assignment->duration_seconds : 0,
            'frecuencia' => $assignment->frecuencia !== null ? (int) $assignment->frecuencia : 0,
            'position' => $assignment->position,
            'source' => $assignment->source,
            'periodicity_type' => Assignment::normalizedPeriodicityForApi($assignment->periodicity_type),
            'color' => AssignmentTetrisColor::displayHex(
                $assignment->color_hex,
                $assignment->sub_task_id !== null ? (int) $assignment->sub_task_id : null,
                $assignment->task_id !== null ? (int) $assignment->task_id : null,
            ),
            'operator_id' => $assignment->operator_id !== null ? (int) $assignment->operator_id : null,
            'status' => $assignment->status,
            'started_at' => $assignment->started_at?->toIso8601String(),
            'completed_at' => $assignment->completed_at?->toIso8601String(),
        ];
    }
}
