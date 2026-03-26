<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PlanImportRequest;
use App\Services\Planner\PlanImportCoordinator;
use Illuminate\Http\JsonResponse;

final class PlanImportController extends Controller
{
    public function __invoke(PlanImportRequest $request, PlanImportCoordinator $coordinator): JsonResponse
    {
        return $coordinator->handle($request);
    }
}
