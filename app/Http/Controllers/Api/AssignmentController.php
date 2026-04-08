<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BulkAssignmentRequest;
use App\Services\AssignmentBulkService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Early assignment endpoints: contract for frontend; stub implementation.
 * Will be replaced by real execution flow in Milestone 3.
 */
class AssignmentController extends Controller
{
    public function bulk(BulkAssignmentRequest $request, AssignmentBulkService $assignmentBulkService): JsonResponse
    {
        $this->requireCompanyId($request);

        $data = $assignmentBulkService->sync($request->validated());

        return response()->json(['data' => $data]);
    }

    public function myAssignments(): JsonResponse
    {
        $assignments = $this->stubAssignmentsList();

        return response()->json([
            'data' => $assignments,
            'meta' => ['total' => count($assignments)],
        ]);
    }

    public function show(string $assignmentId): JsonResponse
    {
        $assignment = $this->stubAssignmentDetail($assignmentId);

        return response()->json(['data' => $assignment]);
    }

    public function start(string $assignmentId): JsonResponse
    {
        $assignment = $this->stubAssignmentDetail($assignmentId);
        $assignment['status'] = 'in_progress';
        $assignment['started_at'] = now()->utc()->toIso8601String();

        return response()->json(['data' => $assignment]);
    }

    public function complete(string $assignmentId, Request $request): JsonResponse
    {
        $assignment = $this->stubAssignmentDetail($assignmentId);
        $assignment['status'] = 'completed';
        $assignment['completed_at'] = now()->utc()->toIso8601String();
        $assignment['observations'] = $request->input('observations');

        return response()->json(['data' => $assignment]);
    }

    public function updateStatus(string $assignmentId, Request $request): JsonResponse
    {
        $assignment = $this->stubAssignmentDetail($assignmentId);
        $assignment['status'] = $request->input('status', $assignment['status']);

        return response()->json(['data' => $assignment]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function stubAssignmentsList(): array
    {
        return [
            [
                'id' => 'assignment-stub-1',
                'scheduled_date' => now()->toDateString(),
                'status' => 'pending',
                'task_name' => 'a. Barrido',
                'location_name' => 'Edificio de oficinas Planner',
                'area_name' => 'PB - Hall',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function stubAssignmentDetail(string $assignmentId): array
    {
        return [
            'id' => $assignmentId,
            'scheduled_date' => now()->toDateString(),
            'status' => 'pending',
            'started_at' => null,
            'completed_at' => null,
            'task_name' => 'a. Barrido',
            'location_name' => 'Edificio de oficinas Planner',
            'area_name' => 'PB - Hall',
            'observations' => null,
        ];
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
