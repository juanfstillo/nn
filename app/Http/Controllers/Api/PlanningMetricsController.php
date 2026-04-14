<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PlanningMetricsService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PlanningMetricsController extends Controller
{
    public function __construct(
        private readonly PlanningMetricsService $planningMetricsService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requireCompanyId($request);

        $validated = $request->validate([
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date'],
        ]);

        $companyId = (int) $request->user()->company_id;

        $metrics = $this->planningMetricsService->forCompanyAndDateRange(
            $companyId,
            (string) $validated['date_from'],
            (string) $validated['date_to'],
        );

        return response()->json([
            'data' => [
                'total_assignments' => $metrics['total_assignments'],
                'completed_assignments' => $metrics['completed_assignments'],
                'completion_rate' => $metrics['completion_rate'],
                'assigned_modules' => $metrics['modules_with_operator'],
                'unassigned_modules' => $metrics['modules_without_operator'],
            ],
        ]);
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
