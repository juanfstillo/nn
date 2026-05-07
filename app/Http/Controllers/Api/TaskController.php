<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class TaskController extends Controller
{
    /**
     * Catálogo para el calendario: cada elemento usa `id` = `sub_tasks.id` (unidad operativa),
     * no `tasks.id`, manteniendo la forma histórica del JSON por compatibilidad con el cliente.
     */
    public function index(Request $request): JsonResponse
    {
        $this->requireCompanyId($request);

        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'sector' => ['sometimes', 'nullable', 'string', 'max:255'],
            'subsector' => ['sometimes', 'nullable', 'string', 'max:255'],
            'rubro' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $companyId = (int) $request->user()->company_id;

        $pick = DB::table('plan_items')
            ->join('work_plans', 'work_plans.id', '=', 'plan_items.work_plan_id')
            ->where('work_plans.company_id', $companyId)
            ->whereNull('plan_items.deleted_at')
            ->whereNull('work_plans.deleted_at')
            ->select('plan_items.sub_task_id')
            ->selectRaw('MIN(plan_items.id) as first_plan_item_id')
            ->groupBy('plan_items.sub_task_id');

        $query = DB::table('sub_tasks')
            ->joinSub($pick, 'pick', function ($join) {
                $join->on('pick.sub_task_id', '=', 'sub_tasks.id');
            })
            ->join('plan_items as pi', 'pi.id', '=', 'pick.first_plan_item_id')
            ->join('areas', 'areas.id', '=', 'pi.area_id')
            ->join('location_area', 'location_area.area_id', '=', 'areas.id')
            ->join('locations', 'locations.id', '=', 'location_area.location_id')
            ->whereNull('sub_tasks.deleted_at')
            ->select([
                'sub_tasks.id',
                'sub_tasks.name',
            ])
            ->selectRaw("'' as rubro")
            ->selectRaw('MIN(locations.name) as sector')
            ->selectRaw('areas.name as subsector')
            /*
             * frecuencia: integer from plan_item_task_configs.times_per_week for rows created by
             * Planner import (column name is legacy; value = planner frequency_code from JSON).
             * Legacy plan_items without configs → subquery returns NULL → COALESCE 0.
             */
            ->selectRaw(
                'COALESCE((
                    SELECT pit.times_per_week
                    FROM plan_item_task_configs pit
                    WHERE pit.plan_item_id = pi.id
                      AND pit.deleted_at IS NULL
                    ORDER BY pit.sort_order ASC, pit.id ASC
                    LIMIT 1
                ), 0) as frecuencia'
            )
            /*
             * tiempoPorVez: seconds. Prefer plan_item_task_configs.duration_seconds; if absent,
             * derive from duration_minutes * 60. No config → 0 (explicit fallback for legacy data).
             */
            ->selectRaw(
                'COALESCE((
                    SELECT
                        CASE
                            WHEN pit.duration_seconds IS NOT NULL THEN pit.duration_seconds
                            WHEN pit.duration_minutes IS NOT NULL THEN pit.duration_minutes * 60
                            ELSE NULL
                        END
                    FROM plan_item_task_configs pit
                    WHERE pit.plan_item_id = pi.id
                      AND pit.deleted_at IS NULL
                    ORDER BY pit.sort_order ASC, pit.id ASC
                    LIMIT 1
                ), 0) as tiempoPorVez'
            )
            ->groupBy('sub_tasks.id', 'sub_tasks.name', 'areas.name');

        if (! empty($validated['search'])) {
            $term = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim($validated['search'])).'%';
            $query->where('sub_tasks.name', 'like', $term);
        }

        if (! empty($validated['sector'])) {
            $s = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim($validated['sector'])).'%';
            $query->havingRaw('MIN(locations.name) like ?', [$s]);
        }

        if (! empty($validated['subsector'])) {
            $s = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim($validated['subsector'])).'%';
            $query->where('areas.name', 'like', $s);
        }

        if (! empty($validated['rubro'])) {
            $s = '%'.str_replace(['%', '_'], ['\\%', '\\_'], trim($validated['rubro'])).'%';
            $query->where(function ($q) use ($s) {
                $q->where('sub_tasks.name', 'like', $s)
                    ->orWhere('sub_tasks.abbreviation', 'like', $s)
                    ->orWhere('sub_tasks.description', 'like', $s);
            });
        }

        $rows = $query
            ->orderBy('sub_tasks.name')
            ->get()
            ->map(static fn ($row) => [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'rubro' => (string) $row->rubro,
                'sector' => (string) $row->sector,
                'subsector' => (string) $row->subsector,
                'frecuencia' => (int) $row->frecuencia,
                'tiempoPorVez' => (int) $row->tiempoPorVez,
            ]);

        return TaskResource::collection($rows)->response();
    }

    private function requireCompanyId(Request $request): void
    {
        if ($request->user()?->company_id === null) {
            throw new HttpResponseException(response()->json([
                'error' => [
                    'code' => 'COMPANY_REQUIRED',
                    'message' => 'Authenticated user has no company assigned.',
                ],
            ], 403));
        }
    }
}
