<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Planner;

use App\Http\Controllers\Controller;
use App\Http\Requests\PlannerPayloadRequest;
use App\Http\Resources\Planner\ImportPreviewResource;
use App\Services\Planner\PlannerPreviewService;
use Illuminate\Http\JsonResponse;

/**
 * Returns UI-ready import summary from Planner payload (no persistence).
 */
class PlannerImportPreviewController extends Controller
{
    public function __invoke(PlannerPayloadRequest $request, PlannerPreviewService $preview): JsonResponse
    {
        $payload = $request->all();
        $summary = $preview->buildImportPreview($payload);

        return (new ImportPreviewResource($summary))->response();
    }
}
