<?php

declare(strict_types=1);

namespace App\Services\Planner;

/**
 * Flattens Planner document sectors/subsectors/tasks into a list with optional filters.
 */
class PlannerTaskFlattener
{
    /**
     * Flatten all tasks from payload into a list. Optional filters by sector_name, subsector_name, rubro, surface, intensity.
     *
     * @param array<string, mixed> $filters Keys: sector_name, subsector_name, rubro, surface, intensity (all optional)
     * @return array<int, array<string, mixed>>
     */
    public function flatten(array $payload, array $filters = []): array
    {
        $result = [];
        $sectors = $payload['sectors'] ?? [];

        foreach ($sectors as $sector) {
            $sectorName = $sector['name'] ?? '';
            if (! $this->matchesFilter($sectorName, $filters['sector_name'] ?? null)) {
                continue;
            }

            foreach ($sector['subsectors'] ?? [] as $sub) {
                $subsectorName = $sub['name'] ?? '';
                if (! $this->matchesFilter($subsectorName, $filters['subsector_name'] ?? null)) {
                    continue;
                }

                foreach ($sub['tasks'] ?? [] as $task) {
                    if (! $this->matchesFilter((string) ($task['rubro'] ?? ''), $filters['rubro'] ?? null)) {
                        continue;
                    }
                    if (! $this->matchesFilter((string) ($task['surface'] ?? ''), $filters['surface'] ?? null)) {
                        continue;
                    }
                    if (! $this->matchesFilter((string) ($task['intensity'] ?? ''), $filters['intensity'] ?? null)) {
                        continue;
                    }

                    $result[] = $this->taskToFlatItem($task, $sectorName, $subsectorName);
                }
            }
        }

        return $result;
    }

    /**
     * Build navigable tree (sectors -> subsectors -> tasks) for frontend.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buildTree(array $payload): array
    {
        $tree = [];
        $sectors = $payload['sectors'] ?? [];

        foreach ($sectors as $sectorIndex => $sector) {
            $sectorName = $sector['name'] ?? '';
            $children = [];

            foreach ($sector['subsectors'] ?? [] as $subIndex => $sub) {
                $subsectorName = $sub['name'] ?? '';
                $taskChildren = [];

                foreach ($sub['tasks'] ?? [] as $task) {
                    $taskChildren[] = [
                        'id' => 'task-' . ($task['id'] ?? $subIndex),
                        'planner_task_id' => (int) ($task['id'] ?? 0),
                        'name' => $task['name'] ?? '',
                        'surface' => $task['surface'] ?? '',
                        'intensity' => $task['intensity'] ?? '',
                        'frequency_code' => (int) ($task['frecuency'] ?? $task['recommendedFrequency'] ?? 0),
                        'surface_size' => (int) ($task['surfaceSize'] ?? 0),
                        'estimated_seconds' => (int) ($task['tiempoPorVez'] ?? 0),
                    ];
                }

                $children[] = [
                    'id' => 'subsector-' . $subIndex,
                    'name' => $subsectorName,
                    'task_count' => count($taskChildren),
                    'children' => $taskChildren,
                ];
            }

            $tree[] = [
                'id' => 'sector-' . $sectorIndex,
                'name' => $sectorName,
                'children' => $children,
            ];
        }

        return $tree;
    }

    /**
     * Get document summary (company, counts, total estimated seconds).
     */
    public function buildSummary(array $payload): array
    {
        $sectors = $payload['sectors'] ?? [];
        $sectorCount = count($sectors);
        $subsectorCount = 0;
        $taskCount = 0;
        $totalSeconds = 0;

        foreach ($sectors as $sector) {
            $subsectors = $sector['subsectors'] ?? [];
            $subsectorCount += count($subsectors);
            foreach ($subsectors as $sub) {
                foreach ($sub['tasks'] ?? [] as $task) {
                    $taskCount++;
                    $totalSeconds += (int) ($task['tiempoPorVez'] ?? 0);
                }
            }
        }

        return [
            'company_name' => $payload['companyName'] ?? '',
            'company_size' => $payload['companySize'] ?? '',
            'contact_name' => $payload['name'] ?? '',
            'sector_count' => $sectorCount,
            'subsector_count' => $subsectorCount,
            'task_count' => $taskCount,
            'total_estimated_seconds' => $totalSeconds,
        ];
    }

    /**
     * Find a single task by planner task id within the payload.
     */
    public function findTask(array $payload, int $plannerTaskId): ?array
    {
        $flat = $this->flatten($payload, []);

        foreach ($flat as $item) {
            if ((int) ($item['planner_task_id'] ?? 0) === $plannerTaskId) {
                return $item;
            }
        }

        return null;
    }

    private function matchesFilter(?string $value, ?string $filter): bool
    {
        if ($filter === null || $filter === '') {
            return true;
        }

        return $value !== null && stripos($value, $filter) !== false;
    }

    /**
     * @param array<string, mixed> $task
     * @return array<string, mixed>
     */
    private function taskToFlatItem(array $task, string $sectorName, string $subsectorName): array
    {
        return [
            'planner_task_id' => (int) ($task['id'] ?? 0),
            'sector_name' => $sectorName,
            'subsector_name' => $subsectorName,
            'name' => $task['name'] ?? '',
            'rubro' => $task['rubro'] ?? '',
            'surface' => $task['surface'] ?? '',
            'surface_id' => $task['surfaceId'] ?? '',
            'surface_id_real' => (int) ($task['surfaceIdReal'] ?? 0),
            'intensity' => $task['intensity'] ?? '',
            'frequency_code' => (int) ($task['frecuency'] ?? $task['recommendedFrequency'] ?? 0),
            'surface_size' => (int) ($task['surfaceSize'] ?? 0),
            'recommended_frequency' => (int) ($task['recommendedFrequency'] ?? 0),
            'estimated_seconds' => (int) ($task['tiempoPorVez'] ?? 0),
        ];
    }
}
