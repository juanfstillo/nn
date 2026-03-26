<?php

declare(strict_types=1);

namespace App\Services\Planner;

/**
 * Builds import preview and normalized preview from raw Planner payload.
 * Used by validate, import-preview and normalize-preview endpoints.
 */
class PlannerPreviewService
{
    public function __construct(
        private readonly PlannerPayloadNormalizer $normalizer,
    ) {}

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
     * Delegates to {@see PlannerPayloadNormalizer::normalizeForOperationalImport} so the future import uses the same projection.
     */
    public function buildNormalizePreview(array $payload): array
    {
        return $this->normalizer->normalizeForOperationalImport($payload);
    }
}
