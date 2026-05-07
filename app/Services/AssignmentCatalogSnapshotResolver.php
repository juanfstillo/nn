<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Resuelve frecuencia y duración (segundos) desde el catálogo persistido (plan_items + plan_item_task_configs)
 * para la misma empresa y sub_tarea, alineado con la primera línea de plan por id (como GET /api/tasks).
 *
 * Si no hay config (p. ej. plan_item sin plan_item_task_configs), devuelve nulls — el assignment puede
 * guardar null y /full expondrá 0 como fallback numérico.
 */
final class AssignmentCatalogSnapshotResolver
{
    /**
     * @return array{frecuencia: int|null, duration_seconds: int|null}
     */
    public function snapshotForSubTaskInCompany(int $subTaskId, int $companyId): array
    {
        $planItemId = DB::table('plan_items as pi')
            ->join('work_plans as wp', 'wp.id', '=', 'pi.work_plan_id')
            ->where('pi.sub_task_id', $subTaskId)
            ->where('wp.company_id', $companyId)
            ->whereNull('pi.deleted_at')
            ->whereNull('wp.deleted_at')
            ->min('pi.id');

        if ($planItemId === null) {
            return ['frecuencia' => null, 'duration_seconds' => null];
        }

        $config = DB::table('plan_item_task_configs')
            ->where('plan_item_id', $planItemId)
            ->whereNull('deleted_at')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->select(['times_per_week', 'duration_seconds', 'duration_minutes'])
            ->first();

        if ($config === null) {
            return ['frecuencia' => null, 'duration_seconds' => null];
        }

        $frecuencia = $config->times_per_week !== null ? (int) $config->times_per_week : null;

        $durationSeconds = null;
        if ($config->duration_seconds !== null) {
            $durationSeconds = (int) $config->duration_seconds;
        } elseif ($config->duration_minutes !== null) {
            $durationSeconds = (int) $config->duration_minutes * 60;
        }

        return [
            'frecuencia' => $frecuencia,
            'duration_seconds' => $durationSeconds,
        ];
    }
}
