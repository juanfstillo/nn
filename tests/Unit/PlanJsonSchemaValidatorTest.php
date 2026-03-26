<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Planner\PlanJsonSchemaValidator;
use PHPUnit\Framework\TestCase;

class PlanJsonSchemaValidatorTest extends TestCase
{
    public function test_accepts_fixture_planner_sample(): void
    {
        $path = dirname(__DIR__).'/../database/fixtures/planner_sample.json';
        $payload = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($payload);

        $validator = new PlanJsonSchemaValidator;
        $result = $validator->validate($payload);

        $this->assertTrue($result['valid'], json_encode($result['errors']));
        $this->assertSame('v1', $validator->version());
    }

    public function test_rejects_missing_company_name(): void
    {
        $validator = new PlanJsonSchemaValidator;
        $result = $validator->validate([
            'sectors' => [
                [
                    'name' => 'L',
                    'subsectors' => [
                        ['name' => 'A', 'tasks' => []],
                    ],
                ],
            ],
        ]);

        $this->assertFalse($result['valid']);
        $this->assertNotEmpty($result['errors']);
    }

    public function test_rejects_empty_sectors(): void
    {
        $validator = new PlanJsonSchemaValidator;
        $result = $validator->validate([
            'companyName' => 'X',
            'sectors' => [],
        ]);

        $this->assertFalse($result['valid']);
    }
}
