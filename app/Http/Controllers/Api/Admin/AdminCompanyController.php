<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\User;
use App\Services\CompanyProvisioningService;
use App\Support\RoleCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Platform-owner CRUD over client accounts (companies + licenses + quotas).
 */
final class AdminCompanyController extends Controller
{
    public function index(): JsonResponse
    {
        $companies = Company::query()->with('roleQuotas.role')->orderBy('id')->get();

        $usage = CompanyMembership::query()
            ->select('company_id', 'role_id', DB::raw('count(*) as used'))
            ->groupBy('company_id', 'role_id')
            ->get()
            ->groupBy('company_id');

        $data = $companies->map(function (Company $company) use ($usage) {
            $companyUsage = $usage->get($company->id, collect());

            return [
                'id' => $company->id,
                'name' => $company->name,
                'status' => $company->status,
                'license_expires_at' => $company->license_expires_at?->toDateString(),
                'license_active' => $company->hasActiveLicense(),
                'members_total' => (int) $companyUsage->sum('used'),
                'quotas' => $company->roleQuotas->map(fn ($quota) => [
                    'role' => $quota->role?->name,
                    'role_slug' => $quota->role?->slug,
                    'quota' => $quota->quota,
                    'used' => (int) ($companyUsage->firstWhere('role_id', $quota->role_id)->used ?? 0),
                ])->values(),
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    public function store(Request $request, CompanyProvisioningService $provisioning): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'string', 'email', 'max:255'],
            'owner_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'license_expires_at' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'quotas' => ['sometimes', 'array'],
            'quotas.*' => ['integer', 'min:0'],
        ]);

        foreach (array_keys($validated['quotas'] ?? []) as $slug) {
            if (! array_key_exists($slug, RoleCatalog::ALL)) {
                return response()->json([
                    'error' => [
                        'code' => 'INVALID_ROLE_SLUG',
                        'message' => sprintf(
                            'Unknown role slug "%s". Valid slugs: %s',
                            $slug,
                            implode(', ', array_keys(RoleCatalog::ALL)),
                        ),
                    ],
                ], 422);
            }
        }

        $company = $provisioning->create($validated);

        $owner = User::query()->where('email', $validated['owner_email'])->firstOrFail();

        return response()->json([
            'data' => [
                'id' => $company->id,
                'name' => $company->name,
                'status' => $company->status,
                'license_expires_at' => $company->license_expires_at?->toDateString(),
                'owner' => [
                    'id' => $owner->id,
                    'email' => $owner->email,
                    'invited' => $owner->password === null,
                ],
                'quotas' => $company->roleQuotas->map(fn ($quota) => [
                    'role_slug' => $quota->role?->slug,
                    'quota' => $quota->quota,
                ])->values(),
            ],
        ], 201);
    }

    public function update(Request $request, int $company): JsonResponse
    {
        $model = Company::query()->findOrFail($company);

        $validated = $request->validate([
            'license_expires_at' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'status' => ['sometimes', 'string', Rule::in(['active', 'suspended'])],
        ]);

        $model->fill($validated)->save();

        return response()->json([
            'data' => [
                'id' => $model->id,
                'name' => $model->name,
                'status' => $model->status,
                'license_expires_at' => $model->license_expires_at?->toDateString(),
                'license_active' => $model->hasActiveLicense(),
            ],
        ]);
    }
}
