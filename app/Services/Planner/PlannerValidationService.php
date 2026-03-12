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

        if (! empty($payload['sectors'])) {
            foreach ($payload['sectors'] as $i => $sector) {
                if (empty($sector['name'])) {
                    $errors[] = [
                        'code' => 'SECTOR_MISSING_NAME',
                        'message' => "Sector at index {$i} must have a 'name'.",
                    ];
                }
                $subsectors = $sector['subsectors'] ?? [];
                if (! is_array($subsectors)) {
                    $errors[] = [
                        'code' => 'SUBSECTORS_NOT_ARRAY',
                        'message' => "Sector at index {$i} must have 'subsectors' as array.",
                    ];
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
        foreach ($sectors as $sector) {
            foreach ($sector['subsectors'] ?? [] as $sub) {
                foreach ($sub['tasks'] ?? [] as $task) {
                    if (array_key_exists(self::LEGACY_FREQUENCY_FIELD, $task)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}
