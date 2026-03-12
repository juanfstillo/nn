<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Planner;

use App\Http\Controllers\Controller;
use App\Http\Resources\Planner\ValidationResultResource;
use App\Services\Planner\PlannerValidationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Validates Planner payload shape and returns is_valid, errors, warnings.
 */
class PlannerValidateController extends Controller
{
    public function __invoke(Request $request, PlannerValidationService $validator): JsonResponse
    {
        $payload = $request->all();
        $result = $validator->validate($payload);

        return (new ValidationResultResource($result))->response();
    }
}
