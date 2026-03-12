<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Planner;

use App\Http\Controllers\Controller;
use App\Http\Resources\Planner\DocumentSummaryResource;
use App\Services\Planner\PlannerDocumentProvider;
use App\Services\Planner\PlannerTaskFlattener;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Serves Planner document by id (fixture-backed for v0): raw, summary, tree, tasks.
 */
class PlannerDocumentController extends Controller
{
    public function show(string $documentId, PlannerDocumentProvider $provider): JsonResponse
    {
        $document = $provider->getDocument($documentId);

        if ($document === null) {
            return $this->documentNotFound($documentId);
        }

        return response()->json(['data' => $document]);
    }

    public function summary(string $documentId, PlannerDocumentProvider $provider, PlannerTaskFlattener $flattener): JsonResponse
    {
        $document = $provider->getDocument($documentId);

        if ($document === null) {
            return $this->documentNotFound($documentId);
        }

        $summary = $flattener->buildSummary($document);

        return (new DocumentSummaryResource($summary))->response();
    }

    public function tree(string $documentId, PlannerDocumentProvider $provider, PlannerTaskFlattener $flattener): JsonResponse
    {
        $document = $provider->getDocument($documentId);

        if ($document === null) {
            return $this->documentNotFound($documentId);
        }

        $tree = $flattener->buildTree($document);

        return response()->json(['data' => $tree]);
    }

    public function tasks(Request $request, string $documentId, PlannerDocumentProvider $provider, PlannerTaskFlattener $flattener): JsonResponse
    {
        $document = $provider->getDocument($documentId);

        if ($document === null) {
            return $this->documentNotFound($documentId);
        }

        $filters = $request->only(['sector_name', 'subsector_name', 'rubro', 'surface', 'intensity']);
        $items = $flattener->flatten($document, $filters);

        return (new \App\Http\Resources\Planner\TaskListResource($items))->response();
    }

    public function showTask(string $documentId, int $plannerTaskId, PlannerDocumentProvider $provider, PlannerTaskFlattener $flattener): JsonResponse
    {
        $document = $provider->getDocument($documentId);

        if ($document === null) {
            return $this->documentNotFound($documentId);
        }

        $task = $flattener->findTask($document, $plannerTaskId);

        if ($task === null) {
            return response()->json([
                'error' => [
                    'code' => 'TASK_NOT_FOUND',
                    'message' => "Task with planner_task_id {$plannerTaskId} not found in document.",
                    'details' => [],
                ],
            ], 404);
        }

        return response()->json(['data' => $task]);
    }

    private function documentNotFound(string $documentId): JsonResponse
    {
        return response()->json([
            'error' => [
                'code' => 'DOCUMENT_NOT_FOUND',
                'message' => "Planner document {$documentId} not found.",
                'details' => [],
            ],
        ], 404);
    }
}
