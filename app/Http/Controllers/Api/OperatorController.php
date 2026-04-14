<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOperatorRequest;
use App\Http\Requests\UpdateOperatorRequest;
use App\Http\Resources\OperatorResource;
use App\Services\OperatorService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Http\Response;

final class OperatorController extends Controller
{
    public function __construct(
        private readonly OperatorService $operatorService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->requireCompanyId($request);

        $filters = $request->validate([
            'status' => ['sometimes', 'nullable', 'string', Rule::in(['active', 'inactive', 'all'])],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $perPage = isset($filters['per_page']) ? (int) $filters['per_page'] : null;

        $paginator = $this->operatorService->paginate(
            [
                'status' => $filters['status'] ?? null,
                'search' => $filters['search'] ?? null,
            ],
            $perPage
        );

        return OperatorResource::collection($paginator)->response();
    }

    public function store(StoreOperatorRequest $request): JsonResponse
    {
        $this->requireCompanyId($request);

        $operator = $this->operatorService->create($request->validated());

        return (new OperatorResource($operator))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateOperatorRequest $request, int $operator): JsonResponse
    {
        $this->requireCompanyId($request);

        $updated = $this->operatorService->update($operator, $request->validated());

        return (new OperatorResource($updated))->response();
    }

    public function destroy(Request $request, int $operator): Response
    {
        $this->requireCompanyId($request);
        $this->operatorService->delete($operator);

        return response()->noContent();
    }

    private function requireCompanyId(Request $request): int
    {
        $companyId = $request->user()?->company_id;

        if ($companyId === null) {
            throw new HttpResponseException(response()->json([
                'error' => [
                    'code' => 'COMPANY_REQUIRED',
                    'message' => 'Authenticated user has no company assigned.',
                ],
            ], 403));
        }

        return (int) $companyId;
    }
}
