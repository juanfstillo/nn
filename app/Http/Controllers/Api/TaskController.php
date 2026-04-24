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
            ->selectRaw('0 as frecuencia')
            ->selectRaw('0 as tiempoPorVez')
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
