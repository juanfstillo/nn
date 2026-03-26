<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Planner;

use App\Http\Controllers\Controller;
use App\Http\Requests\PlannerPayloadRequest;
use App\Http\Resources\Planner\ValidationResultResource;
use App\Services\Planner\PlannerValidationService;
use Illuminate\Http\JsonResponse;

/**
 * Validates Planner payload shape and returns is_valid, errors, warnings.
 * Uses the same structural rules as other Planner POST endpoints ({@see PlannerPayloadRequest}).
 */
class PlannerValidateController extends Controller
{
    public function __invoke(PlannerPayloadRequest $request, PlannerValidationService $validator): JsonResponse
    {
        $payload = $request->validated();
        $result = $validator->validate($payload);

        return (new ValidationResultResource($result))->response();
    }
}
