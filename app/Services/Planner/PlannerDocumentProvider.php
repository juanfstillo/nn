<?php

declare(strict_types=1);

namespace App\Services\Planner;

use Illuminate\Support\Facades\File;

/**
 * Provides Planner documents from local fixture for early frontend integration.
 * Will be replaced by MongoDB-backed provider in Milestone 3.
 */
class PlannerDocumentProvider
{
    private const FIXTURE_PATH = 'database/fixtures/planner_sample.json';

    /**
     * Get raw Planner payload by document id.
     * For v0, any documentId returns the same fixture.
     */
    public function getDocument(string $documentId): ?array
    {
        $path = base_path(self::FIXTURE_PATH);

        if (! File::exists($path)) {
            return null;
        }

        $contents = File::get($path);
        $data = json_decode($contents, true);

        return is_array($data) ? $data : null;
    }

    /**
     * Check if a document exists (for 404 handling).
     */
    public function exists(string $documentId): bool
    {
        return $this->getDocument($documentId) !== null;
    }
}
