<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Assignment;
use App\Models\WorkModule;
use Carbon\Carbon;

final class PlanningMetricsService
{
    /**
     * @return array{
     *     total_assignments: int,
     *     completed_assignments: int,
     *     in_progress_assignments: int,
     *     pending_assignments: int,
     *     completion_rate: float,
     *     modules_with_operator: int,
     *     modules_without_operator: int
     * }
     */
    public function forCompanyAndDateRange(int $companyId, string $dateFrom, string $dateTo): array
    {
        $rangeStart = Carbon::parse($dateFrom)->toDateString();
        $rangeEnd = Carbon::parse($dateTo)->toDateString();

        $assignmentRow = Assignment::query()
            ->where('company_id', $companyId)
            ->whereBetween('scheduled_date', [$rangeStart, $rangeEnd])
            ->whereNull('deleted_at')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed', [Assignment::STATUS_COMPLETED])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as in_progress', [Assignment::STATUS_IN_PROGRESS])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', [Assignment::STATUS_PENDING])
            ->first();

        $total = (int) ($assignmentRow->total ?? 0);
        $completed = (int) ($assignmentRow->completed ?? 0);
        $inProgress = (int) ($assignmentRow->in_progress ?? 0);
        $pending = (int) ($assignmentRow->pending ?? 0);

        $completionRate = $total > 0 ? $completed / $total : 0.0;

        $moduleRow = WorkModule::query()
            ->where('company_id', $companyId)
            ->whereBetween('scheduled_date', [$rangeStart, $rangeEnd])
            ->whereNull('deleted_at')
            ->selectRaw('SUM(CASE WHEN operator_id IS NOT NULL THEN 1 ELSE 0 END) as with_operator')
            ->selectRaw('SUM(CASE WHEN operator_id IS NULL THEN 1 ELSE 0 END) as without_operator')
            ->first();

        return [
            'total_assignments' => $total,
            'completed_assignments' => $completed,
            'in_progress_assignments' => $inProgress,
            'pending_assignments' => $pending,
            'completion_rate' => $completionRate,
            'modules_with_operator' => (int) ($moduleRow->with_operator ?? 0),
            'modules_without_operator' => (int) ($moduleRow->without_operator ?? 0),
        ];
    }
}
