<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Company;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Per-request company (tenant) context resolved by the ResolveCompanyContext
 * middleware from the authenticated user's memberships. `roleSlug` is null
 * only for legacy users that predate memberships (fallback to users.company_id).
 */
final class CompanyContext
{
    public function __construct(
        public readonly Company $company,
        public readonly ?string $roleSlug,
    ) {}

    public function companyId(): int
    {
        return (int) $this->company->id;
    }

    public function isOperario(): bool
    {
        return $this->roleSlug === RoleCatalog::OPERARIO;
    }

    public static function current(): ?self
    {
        return app()->bound(self::class) ? app(self::class) : null;
    }

    /**
     * Company id of the current context, or the legacy COMPANY_REQUIRED error.
     */
    public static function requireCompanyId(): int
    {
        $current = self::current();

        if ($current === null) {
            throw new HttpResponseException(response()->json([
                'error' => [
                    'code' => 'COMPANY_REQUIRED',
                    'message' => 'Authenticated user has no company assigned.',
                ],
            ], 403));
        }

        return $current->companyId();
    }
}
