<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    /**
     * Return API health status for frontend and load balancers.
     */
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'service' => 'planner-api',
            'version' => 'v0',
            'timestamp' => now()->utc()->toIso8601String(),
        ]);
    }
}
