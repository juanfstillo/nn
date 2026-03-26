<?php

declare(strict_types=1);

namespace App\Services\Planner;

use App\Actions\Planner\ImportPlannerPlanAction;
use App\Exceptions\Planner\CompanyNameRequiredException;
use App\Exceptions\Planner\NoImportablePlanItemsException;
use App\Http\Requests\PlanImportRequest;
use App\Repositories\Mongo\PlanImportHistoryRepository;
use Illuminate\Http\JsonResponse;

/**
 * Orchestrates idempotency (Mongo), JSON Schema validation, and MySQL import.
 *
 * Idempotent replay: same Idempotency-Key + same raw body (SHA-256) returns HTTP 200
 * with the stored JSON body. First successful (or terminal 422) response is stored with HTTP 201 or 422.
 */
final class PlanImportCoordinator
{
    public function __construct(
        private readonly PlanImportHistoryRepository $historyRepository,
        private readonly PlanJsonSchemaValidator $schemaValidator,
        private readonly ImportPlannerPlanAction $importAction,
    ) {}

    public function handle(PlanImportRequest $request): JsonResponse
    {
        $idempotencyKey = trim((string) $request->header('Idempotency-Key', ''));
        if ($idempotencyKey === '') {
            return response()->json([
                'message' => 'Idempotency-Key header is required.',
                'errors' => [
                    ['code' => 'MISSING_IDEMPOTENCY_KEY', 'message' => 'Send a non-empty Idempotency-Key header.'],
                ],
            ], 400);
        }

        $rawBody = $request->getContent();
        $checksum = hash('sha256', $rawBody);

        $this->historyRepository->ensureIndexes();

        $existing = $this->historyRepository->findByIdempotencyKey($idempotencyKey);
        if ($existing !== null) {
            if ($existing->checksum_sha256 !== $checksum) {
                return response()->json([
                    'message' => 'Idempotency-Key was already used with a different request body.',
                    'errors' => [
                        [
                            'code' => 'IDEMPOTENCY_CONFLICT',
                            'message' => 'Reuse the same body or use a new Idempotency-Key.',
                        ],
                    ],
                ], 409);
            }

            $replayStatus = $existing->http_status;
            if ($replayStatus === 201) {
                $replayStatus = 200;
            }

            return response()->json($existing->response_body, $replayStatus);
        }

        $payload = $request->importPayload();
        $schemaVersion = $this->schemaValidator->version();
        $schemaResult = $this->schemaValidator->validate($payload);

        if (! $schemaResult['valid']) {
            $body = [
                'message' => 'JSON Schema validation failed.',
                'schema_version' => $schemaVersion,
                'errors' => $schemaResult['errors'],
            ];
            $this->historyRepository->storeCompleted(
                $idempotencyKey,
                $checksum,
                $rawBody,
                422,
                $body,
                $schemaVersion,
                false,
                $schemaResult['errors'],
                null,
            );

            return response()->json($body, 422);
        }

        try {
            $result = $this->importAction->execute($payload);
        } catch (CompanyNameRequiredException) {
            $body = [
                'message' => 'companyName is required and cannot be blank.',
                'schema_version' => $schemaVersion,
                'errors' => [
                    [
                        'path' => 'companyName',
                        'message' => 'Must be a non-empty string after trim.',
                        'keyword' => null,
                    ],
                ],
            ];
            $this->historyRepository->storeCompleted(
                $idempotencyKey,
                $checksum,
                $rawBody,
                422,
                $body,
                $schemaVersion,
                true,
                null,
                null,
            );

            return response()->json($body, 422);
        } catch (NoImportablePlanItemsException $e) {
            $body = [
                'message' => 'No importable plan items after normalization.',
                'schema_version' => $schemaVersion,
                'errors' => [
                    [
                        'path' => 'sectors',
                        'message' => $e->getMessage(),
                        'keyword' => 'NO_IMPORTABLE_ITEMS',
                        'skipped_items_count' => $e->skippedItemsCount,
                    ],
                ],
            ];
            $this->historyRepository->storeCompleted(
                $idempotencyKey,
                $checksum,
                $rawBody,
                422,
                $body,
                $schemaVersion,
                true,
                $body['errors'],
                null,
            );

            return response()->json($body, 422);
        }

        $body = ['data' => $result];
        $this->historyRepository->storeCompleted(
            $idempotencyKey,
            $checksum,
            $rawBody,
            201,
            $body,
            $schemaVersion,
            true,
            null,
            $result['source_ingestion_id'],
        );

        return response()->json($body, 201);
    }
}
