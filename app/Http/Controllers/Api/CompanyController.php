<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Early context endpoint: list companies visible to the user.
 * Stub implementation for frontend; will be replaced by real data in Milestone 3.
 */
class CompanyController extends Controller
{
    public function index(): JsonResponse
    {
        $companies = $this->stubCompanies();

        return response()->json(['data' => $companies]);
    }

    public function locations(string $companyId): JsonResponse
    {
        $locations = $this->stubLocationsForCompany($companyId);

        return response()->json(['data' => $locations]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function stubCompanies(): array
    {
        return [
            [
                'id' => 'company-planner-sample',
                'name' => 'Planner S.A.',
                'size' => '51 - 100',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function stubLocationsForCompany(string $companyId): array
    {
        return [
            [
                'id' => 'location-0',
                'name' => 'Edificio de oficinas Planner',
                'company_id' => $companyId,
            ],
        ];
    }
}
