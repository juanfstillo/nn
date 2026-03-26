<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Planner\PlannerPayloadNormalizer;
use PHPUnit\Framework\TestCase;

class PlannerPayloadNormalizerTest extends TestCase
{
    public function test_normalize_matches_fixture_sample_counts(): void
    {
        $path = dirname(__DIR__).'/../database/fixtures/planner_sample.json';
        $payload = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($payload);

        $normalizer = new PlannerPayloadNormalizer;
        $out = $normalizer->normalizeForOperationalImport($payload);

        $this->assertSame('Planner S.A.', $out['company']['external_name']);
        $this->assertCount(1, $out['locations']);
        $this->assertSame('Edificio de oficinas Planner', $out['locations'][0]['name']);
        $this->assertCount(1, $out['areas']);
        $this->assertSame('PB - Hall', $out['areas'][0]['name']);
        $this->assertCount(1, $out['plan_items']);
        $this->assertSame('Edificio de oficinas Planner', $out['plan_items'][0]['location_name']);
        $this->assertSame('a. Barrido', $out['plan_items'][0]['task_name']);
        $this->assertSame(14, $out['plan_items'][0]['frequency_code']);
        $this->assertSame(1700, $out['plan_items'][0]['surface_size']);
        $this->assertSame(2550, $out['plan_items'][0]['estimated_seconds']);
    }

    public function test_normalize_uses_recommended_frequency_when_legacy_missing(): void
    {
        /** @var array<string, mixed> $payload */
        $payload = require dirname(__DIR__).'/Fixture/planner_minimal_valid_payload.php';
        $payload['sectors'][0]['subsectors'][0]['tasks'][0]['frecuency'] = 3;
        unset($payload['sectors'][0]['subsectors'][0]['tasks'][0]['recommendedFrequency']);

        $normalizer = new PlannerPayloadNormalizer;
        $out = $normalizer->normalizeForOperationalImport($payload);

        $this->assertSame(3, $out['plan_items'][0]['frequency_code']);
    }

    public function test_normalize_skips_non_array_task_entries(): void
    {
        /** @var array<string, mixed> $payload */
        $payload = require dirname(__DIR__).'/Fixture/planner_minimal_valid_payload.php';
        $payload['sectors'][0]['subsectors'][0]['tasks'][] = 'not-an-object';

        $normalizer = new PlannerPayloadNormalizer;
        $out = $normalizer->normalizeForOperationalImport($payload);

        $this->assertCount(1, $out['plan_items']);
    }
}
