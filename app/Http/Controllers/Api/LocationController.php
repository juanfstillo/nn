<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Early context endpoint: list areas for a location.
 * Stub implementation for frontend; will be replaced by real data in Milestone 3.
 */
class LocationController extends Controller
{
    public function areas(string $locationId): JsonResponse
    {
        $areas = $this->stubAreasForLocation($locationId);

        return response()->json(['data' => $areas]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function stubAreasForLocation(string $locationId): array
    {
        return [
            [
                'id' => 'area-0',
                'name' => 'PB - Hall',
                'location_id' => $locationId,
            ],
        ];
    }
}
