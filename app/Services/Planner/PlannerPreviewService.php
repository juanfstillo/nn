<?php

declare(strict_types=1);

namespace App\Services\Planner;

/**
 * Builds import preview and normalized preview from raw Planner payload.
 * Used by validate, import-preview and normalize-preview endpoints.
 */
class PlannerPreviewService
{
    /**
     * Build UI-ready import summary from raw Planner payload.
     */
    public function buildImportPreview(array $payload): array
    {
        $sectors = $payload['sectors'] ?? [];
        $sectorCount = count($sectors);
        $subsectorCount = 0;
        $taskCount = 0;

        $sectorSummaries = [];
        foreach ($sectors as $index => $sector) {
            $subsectors = $sector['subsectors'] ?? [];
            $subCount = count($subsectors);
            $subsectorCount += $subCount;
            foreach ($subsectors as $sub) {
                $tasks = $sub['tasks'] ?? [];
                $taskCount += count($tasks);
            }
            $sectorSummaries[] = [
                'external_index' => $index,
                'name' => $sector['name'] ?? '',
                'subsector_count' => $subCount,
            ];
        }

        return [
            'company' => [
                'name' => $payload['companyName'] ?? '',
                'size' => $payload['companySize'] ?? '',
                'billing_email' => $payload['emailFactura'] ?? '',
            ],
            'contact' => [
                'name' => $payload['name'] ?? '',
                'email' => $payload['mail'] ?? '',
                'phone' => $payload['phone'] ?? null,
            ],
            'summary' => [
                'sector_count' => $sectorCount,
                'subsector_count' => $subsectorCount,
                'task_count' => $taskCount,
            ],
            'sectors' => $sectorSummaries,
        ];
    }

    /**
     * Build CHECK-domain normalized preview (company, locations, areas, plan_items) without persisting.
     */
    public function buildNormalizePreview(array $payload): array
    {
        $sectors = $payload['sectors'] ?? [];
        $locations = [];
        $areas = [];
        $planItems = [];

        foreach ($sectors as $sector) {
            $locationName = $sector['name'] ?? '';
            $locations[] = ['name' => $locationName];

            $subsectors = $sector['subsectors'] ?? [];
            foreach ($subsectors as $sub) {
                $areaName = $sub['name'] ?? '';
                $areas[] = [
                    'location_name' => $locationName,
                    'name' => $areaName,
                ];

                $tasks = $sub['tasks'] ?? [];
                foreach ($tasks as $task) {
                    $planItems[] = [
                        'area_name' => $areaName,
                        'task_name' => $task['name'] ?? '',
                        'surface' => $task['surface'] ?? '',
                        'intensity' => $task['intensity'] ?? '',
                        'frequency_code' => (int) ($task['frecuency'] ?? $task['recommendedFrequency'] ?? 0),
                        'surface_size' => (int) ($task['surfaceSize'] ?? 0),
                        'estimated_seconds' => (int) ($task['tiempoPorVez'] ?? 0),
                    ];
                }
            }
        }

        return [
            'company' => [
                'external_name' => $payload['companyName'] ?? '',
            ],
            'locations' => $locations,
            'areas' => $areas,
            'plan_items' => $planItems,
        ];
    }
}
