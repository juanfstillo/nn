<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReorderWorkModuleAssignmentsRequest;
use App\Http\Requests\StoreWorkModuleAssignmentRequest;
use App\Http\Requests\StoreWorkModuleRequest;
use App\Http\Requests\UpdateWorkModuleRequest;
use App\Http\Resources\WorkModuleResource;
use App\Models\Assignment;
use App\Services\AssignmentService;
use App\Services\WorkModuleService;
use App\Support\AssignmentTetrisColor;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class WorkModuleController extends Controller
{
    public function __construct(
        private readonly WorkModuleService $workModuleService,
        private readonly AssignmentService $assignmentService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requireCompanyId($request);

        $filters = $request->validate([
            'scheduled_date' => ['sometimes', 'nullable', 'date'],
            'date_from' => ['sometimes', 'nullable', 'required_with:date_to', 'date'],
            'date_to' => ['sometimes', 'nullable', 'required_with:date_from', 'date', 'after_or_equal:date_from'],
            'operator_id' => ['sometimes', 'nullable', 'integer'],
        ]);

        $modules = $this->workModuleService->list([
            'scheduled_date' => $filters['scheduled_date'] ?? null,
            'date_from' => $filters['date_from'] ?? null,
            'date_to' => $filters['date_to'] ?? null,
            'operator_id' => array_key_exists('operator_id', $filters) ? $filters['operator_id'] : null,
        ]);

        return WorkModuleResource::collection($modules)->response();
    }

    public function store(StoreWorkModuleRequest $request): JsonResponse
    {
        $this->requireCompanyId($request);

        $module = $this->workModuleService->create($request->validated());

        return (new WorkModuleResource($module->load('operator')))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateWorkModuleRequest $request, int $work_module): JsonResponse
    {
        $this->requireCompanyId($request);

        $module = $this->workModuleService->update($work_module, $request->validated());

        return (new WorkModuleResource($module))->response();
    }

    public function destroy(Request $request, int $work_module): Response
    {
        $this->requireCompanyId($request);

        $this->workModuleService->delete($work_module);

        return response()->noContent();
    }

    public function reorder(ReorderWorkModuleAssignmentsRequest $request, int $work_module): JsonResponse
    {
        $this->requireCompanyId($request);

        $ids = $request->validated('ordered_assignment_ids');
        $this->workModuleService->reorderAssignments($work_module, array_map(static fn ($id) => (int) $id, $ids));

        return response()->json([
            'data' => [
                'success' => true,
                'ordered_assignment_ids' => array_map(static fn ($id) => (int) $id, $ids),
            ],
        ]);
    }

    public function addAssignment(StoreWorkModuleAssignmentRequest $request, int $work_module): JsonResponse
    {
        $this->requireCompanyId($request);

        $module = $this->workModuleService->findForTenantOrFail($work_module);
        $assignment = $this->assignmentService->createForWorkModule($module, $request->validated());
        $assignment->loadMissing('subTask');

        return response()->json([
            'data' => [
                'id' => $assignment->id,
                'company_id' => $assignment->company_id,
                'work_module_id' => $assignment->work_module_id,
                'task_id' => $assignment->task_id,
                'sub_task_id' => $assignment->sub_task_id,
                'source' => $assignment->source,
                'periodicity_type' => $assignment->periodicity_type ?? Assignment::PERIODICITY_WEEKLY,
                'color_hex' => $assignment->color_hex,
                'color' => AssignmentTetrisColor::displayHex(
                    $assignment->color_hex,
                    $assignment->sub_task_id !== null ? (int) $assignment->sub_task_id : null,
                    $assignment->task_id !== null ? (int) $assignment->task_id : null,
                ),
                'sub_task_name' => $assignment->subTask?->name,
                'scheduled_date' => $assignment->scheduled_date?->format('Y-m-d'),
                'operator_id' => $assignment->operator_id,
                'created_at' => $assignment->created_at?->toIso8601String(),
                'updated_at' => $assignment->updated_at?->toIso8601String(),
            ],
        ], 201);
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
