<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\ReadinessChecker;
use Tests\TestCase;

class ReadyEndpointTest extends TestCase
{
    public function test_ready_returns_json_with_required_structure(): void
    {
        $response = $this->getJson('/api/ready');

        $this->assertContains($response->status(), [200, 503], $response->getContent());
        $response
            ->assertJsonStructure([
                'status',
                'service',
                'timestamp',
                'checks' => [
                    'mysql' => ['status', 'latency_ms', 'error'],
                    'mongo' => ['status', 'latency_ms', 'error'],
                    'redis' => ['status', 'latency_ms', 'error'],
                ],
            ]);

        $this->assertContains($response->json('status'), ['ok', 'degraded']);
        $this->assertSame('planner-api', $response->json('service'));
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/', $response->json('timestamp'));

        foreach (['mysql', 'mongo', 'redis'] as $key) {
            $check = $response->json("checks.{$key}");
            $this->assertContains($check['status'], ['ok', 'fail']);
            $this->assertArrayHasKey('latency_ms', $check);
            $this->assertArrayHasKey('error', $check);
        }
    }

    public function test_ready_returns_200_when_all_checks_ok(): void
    {
        $payload = [
            'status' => 'ok',
            'service' => 'planner-api',
            'timestamp' => now()->toIso8601String(),
            'checks' => [
                'mysql' => ['status' => 'ok', 'latency_ms' => 1, 'error' => null],
                'mongo' => ['status' => 'ok', 'latency_ms' => 2, 'error' => null],
                'redis' => ['status' => 'ok', 'latency_ms' => 0, 'error' => null],
            ],
        ];

        $this->mock(ReadinessChecker::class, function ($mock) use ($payload): void {
            $mock->shouldReceive('run')->once()->andReturn($payload);
        });

        $response = $this->getJson('/api/ready');

        $response->assertStatus(200)
            ->assertJson(['status' => 'ok', 'service' => 'planner-api']);
    }

    public function test_ready_returns_503_when_any_check_fails(): void
    {
        $payload = [
            'status' => 'degraded',
            'service' => 'planner-api',
            'timestamp' => now()->toIso8601String(),
            'checks' => [
                'mysql' => ['status' => 'ok', 'latency_ms' => 1, 'error' => null],
                'mongo' => ['status' => 'fail', 'latency_ms' => null, 'error' => 'Connection refused'],
                'redis' => ['status' => 'ok', 'latency_ms' => 0, 'error' => null],
            ],
        ];

        $this->mock(ReadinessChecker::class, function ($mock) use ($payload): void {
            $mock->shouldReceive('run')->once()->andReturn($payload);
        });

        $response = $this->getJson('/api/ready');

        $response->assertStatus(503)
            ->assertJson(['status' => 'degraded']);
    }
}
