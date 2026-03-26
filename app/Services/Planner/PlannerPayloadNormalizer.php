<?php

declare(strict_types=1);

namespace App\Services\Planner;

/**
 * Maps a raw Planner JSON payload to a CHECK-oriented projection (locations, areas, plan line items).
 * Single source of truth for operational import and /planner/normalize-preview.
 *
 * @phpstan-type PlanItemRow array{
 *     location_name: string,
 *     area_name: string,
 *     task_name: string,
 *     surface: string,
 *     intensity: string,
 *     frequency_code: int,
 *     surface_size: int,
 *     estimated_seconds: int
 * }
 * @phpstan-type OperationalImportProjection array{
 *     company: array{external_name: string},
 *     locations: list<array{name: string}>,
 *     areas: list<array{location_name: string, name: string}>,
 *     plan_items: list<PlanItemRow>
 * }
 */
final class PlannerPayloadNormalizer
{
    /**
     * Project payload into the structure the MySQL import will traverse (no persistence).
     *
     * @param  array<string, mixed>  $payload  Decoded Planner body (sectors tree + companyName, etc.)
     * @return OperationalImportProjection
     */
    public function normalizeForOperationalImport(array $payload): array
    {
        $sectors = $payload['sectors'] ?? [];
        $locations = [];
        $areas = [];
        $planItems = [];

        foreach ($sectors as $sector) {
            $locationName = (string) ($sector['name'] ?? '');
            $locations[] = ['name' => $locationName];

            $subsectors = $sector['subsectors'] ?? [];
            if (! is_array($subsectors)) {
                continue;
            }

            foreach ($subsectors as $sub) {
                $areaName = (string) ($sub['name'] ?? '');
                $areas[] = [
                    'location_name' => $locationName,
                    'name' => $areaName,
                ];

                $tasks = $sub['tasks'] ?? [];
                if (! is_array($tasks)) {
                    continue;
                }

                foreach ($tasks as $task) {
                    if (! is_array($task)) {
                        continue;
                    }
                    $planItems[] = [
                        'location_name' => $locationName,
                        'area_name' => $areaName,
                        'task_name' => (string) ($task['name'] ?? ''),
                        'surface' => (string) ($task['surface'] ?? ''),
                        'intensity' => (string) ($task['intensity'] ?? ''),
                        'frequency_code' => (int) ($task['frecuency'] ?? $task['recommendedFrequency'] ?? 0),
                        'surface_size' => (int) ($task['surfaceSize'] ?? 0),
                        'estimated_seconds' => (int) ($task['tiempoPorVez'] ?? 0),
                    ];
                }
            }
        }

        return [
            'company' => [
                'external_name' => (string) ($payload['companyName'] ?? ''),
            ],
            'locations' => $locations,
            'areas' => $areas,
            'plan_items' => $planItems,
        ];
    }
}
