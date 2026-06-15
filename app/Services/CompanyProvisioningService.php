<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\CompanyRoleQuota;
use App\Models\Role;
use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Platform-level (superadmin) provisioning: creates a client account
 * (company + license + role quotas) and its Owner user in one transaction.
 * Used by both the company:create console command and POST /api/admin/companies.
 */
final class CompanyProvisioningService
{
    /**
     * @param array{
     *     name: string,
     *     owner_email: string,
     *     owner_name?: string|null,
     *     license_expires_at?: string|null,
     *     quotas?: array<string, int>,
     * } $data
     */
    public function create(array $data): Company
    {
        $quotas = $data['quotas'] ?? [];

        foreach (array_keys($quotas) as $slug) {
            if (! array_key_exists($slug, RoleCatalog::ALL)) {
                throw new InvalidArgumentException(sprintf(
                    'Unknown role slug "%s". Valid slugs: %s',
                    $slug,
                    implode(', ', array_keys(RoleCatalog::ALL)),
                ));
            }
        }

        return DB::transaction(function () use ($data, $quotas) {
            $company = Company::query()->create([
                'name' => $data['name'],
                'license_expires_at' => $data['license_expires_at'] ?? null,
                'status' => 'active',
            ]);

            foreach ($quotas as $slug => $quota) {
                $role = Role::query()->where('slug', $slug)->firstOrFail();

                CompanyRoleQuota::query()->create([
                    'company_id' => $company->id,
                    'role_id' => $role->id,
                    'quota' => (int) $quota,
                ]);
            }

            $owner = User::query()->where('email', $data['owner_email'])->first();

            if ($owner === null) {
                // Invited user: no password until they activate their account.
                $owner = User::query()->create([
                    'name' => $data['owner_name'] ?? $data['owner_email'],
                    'email' => $data['owner_email'],
                    'password' => null,
                    'company_id' => $company->id,
                ]);
            }

            $ownerRole = Role::query()->where('slug', RoleCatalog::OWNER)->firstOrFail();

            CompanyMembership::query()->firstOrCreate([
                'user_id' => $owner->id,
                'role_id' => $ownerRole->id,
                'company_id' => $company->id,
            ]);

            return $company->load('roleQuotas.role');
        });
    }
}
