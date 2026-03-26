<?php

declare(strict_types=1);

namespace App\Models\Mongo;

use MongoDB\Laravel\Eloquent\Model;

/**
 * Append-only style history + idempotency outcome for POST /api/plans/import.
 *
 * @property string $idempotency_key
 * @property string $checksum_sha256
 * @property string $status
 * @property int $http_status
 * @property array<string, mixed> $response_body
 * @property bool $schema_valid
 * @property array<int, mixed>|null $validation_errors_summary
 * @property string|null $source_ingestion_id
 * @property string $payload_raw
 * @property string $schema_version
 */
class PlanImportHistory extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'plan_import_history';

    protected $fillable = [
        'idempotency_key',
        'checksum_sha256',
        'status',
        'http_status',
        'response_body',
        'schema_valid',
        'validation_errors_summary',
        'source_ingestion_id',
        'payload_raw',
        'schema_version',
    ];

    protected $casts = [
        'response_body' => 'array',
        'validation_errors_summary' => 'array',
        'schema_valid' => 'boolean',
        'http_status' => 'integer',
    ];
}
