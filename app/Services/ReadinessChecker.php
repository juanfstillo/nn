<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use MongoDB\Driver\Manager;
use MongoDB\Driver\Command;

final class ReadinessChecker
{
    private const SERVICE_NAME = 'planner-api';

    private const MAX_ERROR_LENGTH = 250;

    /**
     * Run all dependency checks and return a structured result.
     * Never throws; all failures are captured in the checks array.
     *
     * @return array{status: 'ok'|'degraded', service: string, timestamp: string, checks: array}
     */
    public function run(): array
    {
        $checks = [
            'mysql' => $this->checkMysql(),
            'mongo' => $this->checkMongo(),
            'redis' => $this->checkRedis(),
        ];

        $allOk = collect($checks)->every(fn (array $c) => ($c['status'] ?? '') === 'ok');
        $status = $allOk ? 'ok' : 'degraded';

        return [
            'status' => $status,
            'service' => self::SERVICE_NAME,
            'timestamp' => now()->toIso8601String(),
            'checks' => $checks,
        ];
    }

    /**
     * @return array{status: 'ok'|'fail', latency_ms: int|null, error: string|null}
     */
    private function checkMysql(): array
    {
        $start = $this->microtimeMs();
        try {
            DB::connection('mysql')->select('SELECT 1');
            return [
                'status' => 'ok',
                'latency_ms' => (int) round($this->microtimeMs() - $start),
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'fail',
                'latency_ms' => null,
                'error' => $this->truncateError($e->getMessage()),
            ];
        }
    }

    /**
     * @return array{status: 'ok'|'fail', latency_ms: int|null, error: string|null}
     */
    private function checkRedis(): array
    {
        $start = $this->microtimeMs();
        try {
            Redis::connection()->ping();
            return [
                'status' => 'ok',
                'latency_ms' => (int) round($this->microtimeMs() - $start),
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'fail',
                'latency_ms' => null,
                'error' => $this->truncateError($e->getMessage()),
            ];
        }
    }

    /**
     * @return array{status: 'ok'|'fail', latency_ms: int|null, error: string|null}
     */
    private function checkMongo(): array
    {
        $start = $this->microtimeMs();
        try {
            $this->mongoPing();
            return [
                'status' => 'ok',
                'latency_ms' => (int) round($this->microtimeMs() - $start),
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'fail',
                'latency_ms' => null,
                'error' => $this->truncateError($e->getMessage()),
            ];
        }
    }

    private function truncateError(string $message): string
    {
        if (mb_strlen($message) <= self::MAX_ERROR_LENGTH) {
            return $message;
        }
        return mb_substr($message, 0, self::MAX_ERROR_LENGTH - 3) . '...';
    }

    /**
     * Execute MongoDB ping using native driver. Uses config/database.php mongodb connection.
     */
    private function mongoPing(): void
    {
        $config = config('database.connections.mongodb', []);
        $dsn = $config['dsn'] ?? $this->buildMongoDsn();
        $database = $config['database'] ?? env('MONGO_DB_DATABASE', 'planner_history');

        $manager = new Manager($dsn);
        $command = new Command(['ping' => 1]);
        $manager->executeCommand($database, $command);
    }

    private function buildMongoDsn(): string
    {
        $host = env('MONGO_DB_HOST', '127.0.0.1');
        $port = env('MONGO_DB_PORT', '27017');
        $database = env('MONGO_DB_DATABASE', 'planner_history');
        $username = env('MONGO_DB_USERNAME');
        $password = env('MONGO_DB_PASSWORD', '');

        if ($username !== null && $username !== '') {
            return sprintf(
                'mongodb://%s:%s@%s:%s/%s',
                $username,
                $password,
                $host,
                $port,
                $database
            );
        }

        return sprintf('mongodb://%s:%s/%s', $host, $port, $database);
    }

    private function microtimeMs(): float
    {
        return microtime(true) * 1000;
    }
}
