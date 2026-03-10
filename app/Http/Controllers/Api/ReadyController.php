<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReadinessChecker;
use Illuminate\Http\JsonResponse;

class ReadyController extends Controller
{
    public function __invoke(ReadinessChecker $checker): JsonResponse
    {
        $result = $checker->run();
        $status = $result['status'] === 'ok' ? 200 : 503;

        return response()->json($result, $status);
    }
}
