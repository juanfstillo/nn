<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkAssignmentRequest;
use App\Http\Requests\MoveAssignmentRequest;
use App\Models\Assignment;
use App\Models\Operator;
use App\Models\Planning;
use App\Services\AssignmentBulkService;
use App\Services\AssignmentExecutionService;
use App\Services\PlanningSnapshotService;
use App\Support\CompanyContext;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssignmentController extends Controller
{
    public function __construct(
        private readonly PlanningSnapshotService $planningSnapshotService,
    ) {}

    public function bulk(BulkAssignmentRequest $request, AssignmentBulkService $assignmentBulkService): JsonResponse
    {
        $this->requireCompanyId($request);

        $data = $assignmentBulkService->sync($request->validated());

        return response()->json(['data' => $data]);
    }

    public function destroy(Request $request, int $assignment): JsonResponse
    {
        $companyId = $this->requireCompanyId($request);

        $model = Assignment::query()
            ->where('company_id', $companyId)
            ->whereKey($assignment)
            ->whereNull('deleted_at')
            ->firstOrFail();

        $model->loadMissing('workModule');
        $model->delete();
        $this->snapshotAfterAssignmentStateChange($model);

        return response()->noContent();
    }

    public function move(MoveAssignmentRequest $request, int $assignment): JsonResponse
    {
        $companyId = $this->requireCompanyId($request);

        $model = Assignment::query()
            ->where('company_id', $companyId)
            ->whereKey($assignment)
            ->whereNull('deleted_at')
            ->firstOrFail();

        $model->load('workModule');
        $oldPlanningId = $model->workModule?->planning_id;

        $targetModuleId = (int) $request->validated('work_module_id');
        if ((int) $model->work_module_id !== $targetModuleId) {
            $maxPosition = Assignment::query()
                ->where('work_module_id', $targetModuleId)
                ->whereNull('deleted_at')
                ->max('position');
            $nextPosition = $maxPosition === null ? 0 : (int) $maxPosition + 1;

            $model->work_module_id = $targetModuleId;
            $model->position = $nextPosition;
        }

        $model->save();

        $model->refresh()->load('workModule');
        $newPlanningId = $model->workModule?->planning_id;

        foreach (array_unique(array_filter([$oldPlanningId, $newPlanningId])) as $planningId) {
            $planning = Planning::query()->find($planningId);
            if ($planning !== null) {
                $this->planningSnapshotService->saveSnapshot($planning);
            }
        }

        return response()->json([
            'data' => [
                'id' => $model->id,
                'work_module_id' => $model->work_module_id,
                'operator_id' => $model->operator_id,
            ],
        ]);
    }

    public function myAssignments(Request $request): JsonResponse
    {
        $companyId = $this->requireCompanyId($request);
        $context = CompanyContext::current();

        $validated = $request->validate([
            'date' => ['sometimes', 'nullable', 'date'],
            'operator_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('operators', 'id')->where(function ($query) use ($companyId) {
                    $query->where('company_id', $companyId)->whereNull('deleted_at');
                }),
            ],
        ]);

        $ownOperatorId = $this->linkedOperatorId($request, $companyId);

        $requestedOperatorId = array_key_exists('operator_id', $validated) && $validated['operator_id'] !== null
            ? (int) $validated['operator_id']
            : null;

        if ($context !== null && $context->restrictsToOwnAssignments()) {
            if ($ownOperatorId === null) {
                $this->failOperatorScope('OPERATOR_NOT_LINKED', 'No operator entry is linked to this user in the company.');
            }

            if ($requestedOperatorId !== null && $requestedOperatorId !== $ownOperatorId) {
                $this->failOperatorScope('OPERATOR_SCOPE_FORBIDDEN', 'Operario users can only access their own assignments.');
            }

            $requestedOperatorId = $ownOperatorId;
        } elseif ($requestedOperatorId === null && $ownOperatorId !== null) {
            // "My" assignments: callers linked to the roster default to their own.
            $requestedOperatorId = $ownOperatorId;
        }

        $scheduledDate = isset($validated['date']) && $validated['date'] !== null
            ? (string) $validated['date']
            : now()->toDateString();

        $query = Assignment::query()
            ->where('company_id', $companyId)
            ->whereDate('scheduled_date', $scheduledDate)
            ->whereNull('deleted_at')
            ->with(['task', 'subTask'])
            ->orderBy('id');

        if ($requestedOperatorId !== null) {
            $query->where('operator_id', $requestedOperatorId);
        }

        $assignments = $query->get()->map(fn (Assignment $a) => $this->assignmentListPayload($a))->all();

        return response()->json([
            'data' => $assignments,
            'meta' => ['total' => count($assignments)],
        ]);
    }

    public function show(Request $request, int $assignment): JsonResponse
    {
        $companyId = $this->requireCompanyId($request);

        $model = Assignment::query()
            ->where('company_id', $companyId)
            ->whereKey($assignment)
            ->whereNull('deleted_at')
            ->with(['task', 'subTask'])
            ->firstOrFail();

        $this->guardOperarioScope($request, $model, $companyId);

        return response()->json([
            'data' => $this->assignmentDetailPayload($model),
        ]);
    }

    public function start(Request $request, int $assignment, AssignmentExecutionService $executionService): JsonResponse
    {
        $companyId = $this->requireCompanyId($request);

        $model = Assignment::query()
            ->where('company_id', $companyId)
            ->whereKey($assignment)
            ->whereNull('deleted_at')
            ->firstOrFail();

        $this->guardOperarioScope($request, $model, $companyId);

        $updated = $executionService->start($model);

        $this->snapshotAfterAssignmentStateChange($updated);

        return response()->json([
            'data' => $this->executionPayload($updated),
        ]);
    }

    public function complete(Request $request, int $assignment, AssignmentExecutionService $executionService): JsonResponse
    {
        $companyId = $this->requireCompanyId($request);

        $model = Assignment::query()
            ->where('company_id', $companyId)
            ->whereKey($assignment)
            ->whereNull('deleted_at')
            ->firstOrFail();

        $this->guardOperarioScope($request, $model, $companyId);

        $updated = $executionService->complete($model);

        $this->snapshotAfterAssignmentStateChange($updated);

        return response()->json([
            'data' => $this->executionPayload($updated),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function assignmentListPayload(Assignment $assignment): array
    {
        $operationalName = $assignment->subTask?->name ?? $assignment->task?->name ?? '';

        return [
            'id' => $assignment->id,
            'task_id' => $assignment->task_id,
            'sub_task_id' => $assignment->sub_task_id,
            'source' => $assignment->source,
            'scheduled_date' => $assignment->scheduled_date->format('Y-m-d'),
            'status' => $assignment->status,
            'task_name' => $operationalName,
            'sub_task_name' => $assignment->subTask?->name,
            'location_name' => null,
            'area_name' => null,
            'description' => $assignment->task?->description,
            'estimated_time' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function assignmentDetailPayload(Assignment $assignment): array
    {
        return array_merge($this->assignmentListPayload($assignment), [
            'started_at' => $assignment->started_at?->toIso8601String(),
            'completed_at' => $assignment->completed_at?->toIso8601String(),
            'observations' => null,
        ]);
    }

    /**
     * Best-effort: persist planning snapshot in Mongo when the assignment belongs to a planning-linked work module.
     */
    private function snapshotAfterAssignmentStateChange(Assignment $assignment): void
    {
        try {
            $assignment->loadMissing('workModule');
            if ($assignment->workModule !== null) {
                $this->planningSnapshotService->saveSnapshotIfWorkModuleLinked($assignment->workModule);
            }
        } catch (\Throwable $e) {
            $workModuleId = $assignment->work_module_id;
            logger()->warning('Planning snapshot refresh failed after assignment state change', [
                'assignment_id' => $assignment->id,
                'work_module_id' => $workModuleId,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);
        }
    }

    private function requireCompanyId(Request $request): int
    {
        return CompanyContext::requireCompanyId();
    }

    private function linkedOperatorId(Request $request, int $companyId): ?int
    {
        $userId = $request->user()?->id;

        if ($userId === null) {
            return null;
        }

        $operatorId = Operator::query()
            ->where('company_id', $companyId)
            ->where('user_id', $userId)
            ->value('id');

        return $operatorId === null ? null : (int) $operatorId;
    }

    /**
     * Operario users may only act on assignments linked to their own operator entry.
     */
    private function guardOperarioScope(Request $request, Assignment $assignment, int $companyId): void
    {
        $context = CompanyContext::current();

        if ($context === null || ! $context->restrictsToOwnAssignments()) {
            return;
        }

        $ownOperatorId = $this->linkedOperatorId($request, $companyId);

        if ($ownOperatorId === null || (int) $assignment->operator_id !== $ownOperatorId) {
            $this->failOperatorScope('OPERATOR_SCOPE_FORBIDDEN', 'Operario users can only access their own assignments.');
        }
    }

    private function failOperatorScope(string $code, string $message): never
    {
        throw new HttpResponseException(response()->json([
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], 403));
    }

    /**
     * @return array<string, mixed>
     */
    private function executionPayload(Assignment $assignment): array
    {
        return [
            'id' => $assignment->id,
            'task_id' => $assignment->task_id,
            'sub_task_id' => $assignment->sub_task_id,
            'source' => $assignment->source,
            'status' => $assignment->status,
            'started_at' => $assignment->started_at?->toIso8601String(),
            'completed_at' => $assignment->completed_at?->toIso8601String(),
        ];
    }
}
