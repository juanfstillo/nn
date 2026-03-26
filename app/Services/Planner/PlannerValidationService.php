<?php

declare(strict_types=1);

namespace App\Services\Planner;

/**
 * Validates Planner payload shape and returns errors and warnings.
 * No full JSON Schema; minimal structural validation for early frontend.
 */
class PlannerValidationService
{
    private const LEGACY_FREQUENCY_FIELD = 'frecuency';

    /**
     * Validate payload and return is_valid, errors list, warnings list.
     *
     * @return array{is_valid: bool, errors: array<int, array{code: string, message: string}>, warnings: array<int, array{code: string, message: string}>}
     */
    public function validate(array $payload): array
    {
        $errors = $this->collectErrors($payload);
        $warnings = $this->collectWarnings($payload);

        return [
            'is_valid' => count($errors) === 0,
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    /**
     * @return array<int, array{code: string, message: string}>
     */
    private function collectErrors(array $payload): array
    {
        $errors = [];

        if (empty($payload['sectors']) || ! is_array($payload['sectors'])) {
            $errors[] = [
                'code' => 'MISSING_SECTORS',
                'message' => 'Payload must contain a non-empty "sectors" array.',
            ];
        }

        if (! empty($payload['sectors']) && is_array($payload['sectors'])) {
            foreach ($payload['sectors'] as $i => $sector) {
                if (! is_array($sector)) {
                    $errors[] = [
                        'code' => 'SECTOR_NOT_OBJECT',
                        'message' => "Sector at index {$i} must be an object.",
                    ];

                    continue;
                }
                if (empty($sector['name'])) {
                    $errors[] = [
                        'code' => 'SECTOR_MISSING_NAME',
                        'message' => "Sector at index {$i} must have a 'name'.",
                    ];
                }
                if (! array_key_exists('subsectors', $sector) || ! is_array($sector['subsectors'])) {
                    $errors[] = [
                        'code' => 'SUBSECTORS_NOT_ARRAY',
                        'message' => "Sector at index {$i} must have 'subsectors' as array.",
                    ];

                    continue;
                }
                foreach ($sector['subsectors'] as $j => $sub) {
                    if (! is_array($sub)) {
                        $errors[] = [
                            'code' => 'SUBSECTOR_NOT_OBJECT',
                            'message' => "Subsector at sector {$i}, index {$j} must be an object.",
                        ];

                        continue;
                    }
                    if (empty($sub['name'])) {
                        $errors[] = [
                            'code' => 'SUBSECTOR_MISSING_NAME',
                            'message' => "Subsector at sector {$i}, index {$j} must have a 'name'.",
                        ];
                    }
                    if (! array_key_exists('tasks', $sub) || ! is_array($sub['tasks'])) {
                        $errors[] = [
                            'code' => 'TASKS_NOT_ARRAY',
                            'message' => "Subsector at sector {$i}, index {$j} must have 'tasks' as array.",
                        ];
                    }
                }
            }
        }

        return $errors;
    }

    /**
     * @return array<int, array{code: string, message: string}>
     */
    private function collectWarnings(array $payload): array
    {
        $warnings = [];

        if ($this->payloadUsesLegacyFrequencyField($payload)) {
            $warnings[] = [
                'code' => 'FIELD_NAME_LEGACY',
                'message' => "Field 'frecuency' uses legacy spelling.",
            ];
        }

        return $warnings;
    }

    private function payloadUsesLegacyFrequencyField(array $payload): bool
    {
        $sectors = $payload['sectors'] ?? [];
        if (! is_array($sectors)) {
            return false;
        }
        foreach ($sectors as $sector) {
            if (! is_array($sector)) {
                continue;
            }
            $subsectors = $sector['subsectors'] ?? [];
            if (! is_array($subsectors)) {
                continue;
            }
            foreach ($subsectors as $sub) {
                if (! is_array($sub)) {
                    continue;
                }
                $tasks = $sub['tasks'] ?? [];
                if (! is_array($tasks)) {
                    continue;
                }
                foreach ($tasks as $task) {
                    if (! is_array($task)) {
                        continue;
                    }
                    if (array_key_exists(self::LEGACY_FREQUENCY_FIELD, $task)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}
