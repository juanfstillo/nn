<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Company;
use App\Models\User;
use App\Support\CompanyContext;
use Closure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves which company (tenant) the request operates on and the caller's
 * role in it, from the X-Company-Id header validated against memberships.
 * Must run after auth:sanctum.
 */
class ResolveCompanyContext
{
    public const HEADER = 'X-Company-Id';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            $context = $this->resolve($user, $request);

            if ($context !== null) {
                if (! $context->company->hasActiveLicense()) {
                    $this->fail(403, 'LICENSE_INACTIVE', 'The company license is expired or suspended.');
                }

                app()->instance(CompanyContext::class, $context);
            }
        }

        return $next($request);
    }

    private function resolve(User $user, Request $request): ?CompanyContext
    {
        $memberships = $user->memberships()
            ->with(['company', 'role'])
            ->get()
            ->filter(fn ($membership) => $membership->company !== null);

        $header = trim((string) $request->header(self::HEADER, ''));

        if ($header !== '') {
            if (! ctype_digit($header)) {
                $this->fail(400, 'COMPANY_HEADER_INVALID', 'X-Company-Id must be a positive integer.');
            }

            $companyId = (int) $header;

            $forCompany = $memberships->where('company_id', $companyId);
            if ($forCompany->isNotEmpty()) {
                return $this->contextFor($forCompany);
            }

            if ($user->is_superadmin) {
                $company = Company::query()->find($companyId);
                if ($company !== null) {
                    return new CompanyContext($company, ['superadmin']);
                }
            }

            $this->fail(403, 'COMPANY_FORBIDDEN', 'You are not a member of the requested company.');
        }

        $companyIds = $memberships->pluck('company_id')->unique();

        // Una sola empresa distinta (aunque sean varios roles) → no hace falta header.
        if ($companyIds->count() === 1) {
            return $this->contextFor($memberships);
        }

        // Varias empresas → desempata por la empresa por defecto del user.
        if ($companyIds->count() > 1) {
            $default = $memberships->where('company_id', $user->company_id);
            if ($default->isNotEmpty()) {
                return $this->contextFor($default);
            }

            $this->fail(400, 'COMPANY_HEADER_REQUIRED', 'User belongs to multiple companies; send X-Company-Id.');
        }

        // Legacy fallback: users created before memberships existed (sin roles).
        if ($user->company_id !== null && $user->company !== null) {
            return new CompanyContext($user->company, []);
        }

        return null;
    }

    /**
     * Construye el contexto a partir de las memberships de UNA empresa,
     * uniendo todos sus roles.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\CompanyMembership>  $memberships
     */
    private function contextFor($memberships): CompanyContext
    {
        $company = $memberships->first()->company;

        $roleSlugs = $memberships
            ->map(fn ($membership) => $membership->role?->slug)
            ->filter()
            ->unique()
            ->values()
            ->all();

        return new CompanyContext($company, $roleSlugs);
    }

    private function fail(int $status, string $code, string $message): never
    {
        throw new HttpResponseException(response()->json([
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], $status));
    }
}
