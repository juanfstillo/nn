<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Planner;

use App\Http\Controllers\Controller;
use App\Http\Requests\PlannerPayloadRequest;
use App\Http\Resources\Planner\NormalizePreviewResource;
use App\Services\Planner\PlannerPreviewService;
use Illuminate\Http\JsonResponse;

/**
 * Returns CHECK-domain normalized preview from Planner payload (no persistence).
 */
class PlannerNormalizePreviewController extends Controller
{
    public function __invoke(PlannerPayloadRequest $request, PlannerPreviewService $preview): JsonResponse
    {
        $payload = $request->all();
        $normalized = $preview->buildNormalizePreview($payload);

        return (new NormalizePreviewResource($normalized))->response();
    }
}
