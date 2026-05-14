<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignPlanningOperatorRequest;
use App\Http\Requests\DuplicatePlanningRequest;
use App\Http\Requests\DuplicatePlanningWeekRequest;
use App\Http\Requests\StorePlanningRequest;
use App\Http\Requests\StorePlanningWorkModuleRequest;
use App\Http\Requests\UpdatePlanningRequest;
use App\Http\Resources\PlanningFullResource;
use App\Http\Resources\PlanningResource;
use App\Http\Resources\WorkModuleResource;
use App\Services\PlanningDuplicationService;
use App\Services\PlanningService;
use App\Services\PlanningSnapshotService;
use App\Services\WorkModuleService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PlanningController extends Controller
{
    public function __construct(
        private readonly PlanningService $planningService,
        private readonly WorkModuleService $workModuleService,
        private readonly PlanningSnapshotService $planningSnapshotService,
        private readonly PlanningDuplicationService $planningDuplicationService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requireCompanyId($request);

        return PlanningResource::collection($this->planningService->list())->response();
    }

    public function store(StorePlanningRequest $request): JsonResponse
    {
        $this->requireCompanyId($request);

        $planning = $this->planningService->create($request->validated())->load(['operator', 'creator']);

        return (new PlanningResource($planning))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, int $planning): JsonResponse
    {
        $this->requireCompanyId($request);

        $model = $this->planningService->findForTenantOrFail($planning)->load(['operator', 'creator']);

        return (new PlanningResource($model))->response();
    }

    public function full(Request $request, int $planning): JsonResponse
    {
        $this->requireCompanyId($request);

        $model = $this->planningService->findForTenantOrFail($planning);
        $full = $this->planningService->loadFull($model);

        return (new PlanningFullResource($full))->response();
    }

    public function update(UpdatePlanningRequest $request, int $planning): JsonResponse
    {
        $this->requireCompanyId($request);

        $updated = $this->planningService->update($planning, $request->validated());
        $this->planningSnapshotService->saveSnapshot($updated);

        return (new PlanningResource($updated))->response();
    }

    public function destroy(Request $request, int $planning): JsonResponse
    {
        $this->requireCompanyId($request);

        $this->planningService->delete($planning);

        return response()->noContent();
    }

    public function assignOperator(AssignPlanningOperatorRequest $request, int $planning): JsonResponse
    {
        $this->requireCompanyId($request);

        $model = $this->planningService->findForTenantOrFail($planning);
        $updated = $this->planningService->assignOperator($model, (int) $request->validated('operator_id'));
        $this->planningSnapshotService->saveSnapshot($updated);

        return (new PlanningResource($updated))->response();
    }

    public function duplicate(DuplicatePlanningRequest $request, int $planning): JsonResponse
    {
        $this->requireCompanyId($request);

        $model = $this->planningService->findForTenantOrFail($planning);
        $validated = $request->validated();
        $copy = $this->planningService->duplicate(
            $model,
            (string) $validated['date_from'],
            (string) $validated['date_to'],
        );

        $this->planningSnapshotService->saveSnapshot($copy);

        return (new PlanningResource($copy))
            ->response()
            ->setStatusCode(201);
    }

    public function duplicateWeek(DuplicatePlanningWeekRequest $request, int $planning): JsonResponse
    {
        $this->requireCompanyId($request);

        $model = $this->planningService->findForTenantOrFail($planning);
        $copy = $this->planningDuplicationService->duplicateWeek($model, $request->duplicationInput());

        $this->planningSnapshotService->saveSnapshot($copy);

        return (new PlanningResource($copy))
            ->response()
            ->setStatusCode(201);
    }

    public function createWorkModule(StorePlanningWorkModuleRequest $request, int $planning): JsonResponse
    {
        $this->requireCompanyId($request);

        $model = $this->planningService->findForTenantOrFail($planning);
        $module = $this->workModuleService->createForPlanning($model, $request->validated());

        return (new WorkModuleResource($module->load('operator')))
            ->response()
            ->setStatusCode(201);
    }

    private function requireCompanyId(Request $request): int
    {
        $companyId = $request->user()?->company_id;

        if ($companyId === null) {
            throw new HttpResponseException(response()->json([
                'error' => [
                    'code' => 'COMPANY_REQUIRED',
                    'message' => 'Authenticated user has no company assigned.',
                ],
            ], 403));
        }

        return (int) $companyId;
    }
}
