<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Planner\PlannerValidationService;
use PHPUnit\Framework\TestCase;

class PlannerValidationServiceTest extends TestCase
{
    public function test_detects_missing_subsectors_array(): void
    {
        $service = new PlannerValidationService;
        $result = $service->validate([
            'sectors' => [
                ['name' => 'A'],
            ],
        ]);

        $this->assertFalse($result['is_valid']);
        $this->assertNotEmpty(array_filter(
            $result['errors'],
            static fn (array $e) => $e['code'] === 'SUBSECTORS_NOT_ARRAY'
        ));
    }

    public function test_detects_tasks_not_array(): void
    {
        $service = new PlannerValidationService;
        $result = $service->validate([
            'sectors' => [
                [
                    'name' => 'A',
                    'subsectors' => [
                        ['name' => 'B', 'tasks' => 'bad'],
                    ],
                ],
            ],
        ]);

        $this->assertFalse($result['is_valid']);
        $this->assertNotEmpty(array_filter(
            $result['errors'],
            static fn (array $e) => $e['code'] === 'TASKS_NOT_ARRAY'
        ));
    }

    public function test_fixture_payload_is_valid_structure(): void
    {
        $path = dirname(__DIR__).'/../database/fixtures/planner_sample.json';
        $payload = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($payload);

        $service = new PlannerValidationService;
        $result = $service->validate($payload);

        $this->assertTrue($result['is_valid'], json_encode($result['errors']));
        $this->assertNotEmpty(array_filter(
            $result['warnings'],
            static fn (array $w) => $w['code'] === 'FIELD_NAME_LEGACY'
        ));
    }
}
