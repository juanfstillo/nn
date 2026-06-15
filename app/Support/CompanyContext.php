<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Company;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Per-request company (tenant) context resolved by the ResolveCompanyContext
 * middleware from the authenticated user's memberships.
 *
 * `roleSlugs` holds ALL the roles the user has in this company (a person can
 * accumulate more than one). Permission checks use the UNION of those roles.
 * Empty for legacy users that predate memberships (fallback to users.company_id).
 */
final class CompanyContext
{
    /**
     * @param  list<string>  $roleSlugs
     */
    public function __construct(
        public readonly Company $company,
        public readonly array $roleSlugs,
    ) {}

    public function companyId(): int
    {
        return (int) $this->company->id;
    }

    /**
     * @return list<string>
     */
    public function roles(): array
    {
        return $this->roleSlugs;
    }

    public function hasRole(string $slug): bool
    {
        return in_array($slug, $this->roleSlugs, true);
    }

    /**
     * El usuario queda acotado a SUS propias asignaciones cuando es operario y
     * no tiene además un rol de gestión (que pueda ver el plan completo).
     */
    public function restrictsToOwnAssignments(): bool
    {
        return $this->hasRole(RoleCatalog::OPERARIO)
            && ! Permissions::allowsAny($this->roleSlugs, 'plannings.view');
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
