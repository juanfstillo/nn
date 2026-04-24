<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Assignment;
use App\Models\Operator;
use App\Models\Planning;
use App\Models\WorkModule;

/**
 * Serializa un planning cargado (loadFull) a array para persistencia en Mongo.
 * Misma forma que expone PlanningFullResource vía API, sin depender de JsonResource.
 */
final class PlanningSnapshotMapper
{
    /**
     * @return array<string, mixed>
     */
    public function map(Planning $planning): array
    {
        return [
            'id' => $planning->id,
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
                'operator_id' => $module->operator_id,
                'scheduled_date' => $module->scheduled_date?->format('Y-m-d'),
                'duration_hours' => $module->duration_hours,
                'assignments' => $module->relationLoaded('assignments')
                    ? $module->assignments
                        ->filter(static function (Assignment $assignment) use ($module) {
                            return (int) $assignment->work_module_id === (int) $module->id
                                && $assignment->scheduled_date->format('Y-m-d') === $module->scheduled_date->format('Y-m-d')
                                && $assignment->operator_id !== null;
                        })
                        ->map(static function (Assignment $assignment) {
                            $sub = $assignment->relationLoaded('subTask') ? $assignment->subTask : null;

                            return [
                                'id' => $assignment->id,
                                'task_id' => $assignment->task_id,
                                'sub_task_id' => $assignment->sub_task_id,
                                'source' => $assignment->source,
                                'sub_task_name' => $sub?->name,
                                'operator_id' => (int) $assignment->operator_id,
                                'status' => $assignment->status,
                                'started_at' => $assignment->started_at?->toIso8601String(),
                                'completed_at' => $assignment->completed_at?->toIso8601String(),
                            ];
                        })->values()->all()
                    : [],
            ];
        })->values()->all();
    }
}
