<?php

declare(strict_types=1);

namespace App\Repositories\Mongo;

use App\Models\Mongo\PlanImportHistory;

final class PlanImportHistoryRepository
{
    private static bool $indexesEnsured = false;

    private const COLLECTION = 'plan_import_history';

    /**
     * Idempotent unique index on idempotency_key (one terminal outcome per key).
     */
    public function ensureIndexes(): void
    {
        if (self::$indexesEnsured) {
            return;
        }

        $connection = PlanImportHistory::query()->getConnection();
        if (! method_exists($connection, 'getMongoDB')) {
            return;
        }

        try {
            $connection->getMongoDB()->selectCollection(self::COLLECTION)->createIndex(
                ['idempotency_key' => 1],
                ['unique' => true, 'name' => 'plan_import_idempotency_key_unique']
            );
        } catch (\Throwable) {
            // Index may already exist or Mongo temporarily unavailable in dev.
        }

        self::$indexesEnsured = true;
    }

    public function resetIndexFlagForTesting(): void
    {
        self::$indexesEnsured = false;
    }

    public function findByIdempotencyKey(string $key): ?PlanImportHistory
    {
        return PlanImportHistory::query()->where('idempotency_key', $key)->first();
    }

    /**
     * @param  array<string, mixed>  $responseBody  First argument to response()->json()
     * @param  list<array<string, mixed>>|null  $validationErrorsSummary
     */
    public function storeCompleted(
        string $idempotencyKey,
        string $checksumSha256,
        string $payloadRaw,
        int $httpStatus,
        array $responseBody,
        string $schemaVersion,
        bool $schemaValid,
        ?array $validationErrorsSummary,
        ?string $sourceIngestionId,
    ): void {
        PlanImportHistory::query()->create([
            'idempotency_key' => $idempotencyKey,
            'checksum_sha256' => $checksumSha256,
            'status' => 'completed',
            'http_status' => $httpStatus,
            'response_body' => $responseBody,
            'schema_valid' => $schemaValid,
            'validation_errors_summary' => $validationErrorsSummary,
            'source_ingestion_id' => $sourceIngestionId,
            'payload_raw' => $payloadRaw,
            'schema_version' => $schemaVersion,
        ]);
    }

    public function truncateForTesting(): void
    {
        $connection = PlanImportHistory::query()->getConnection();
        if (method_exists($connection, 'getMongoDB')) {
            $connection->getMongoDB()->selectCollection(self::COLLECTION)->deleteMany([]);
        }
    }
}
