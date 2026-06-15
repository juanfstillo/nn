<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\CompanyContext;
use App\Support\Permissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Role-based guard for business endpoints. Reads the caller's role in the
 * current company (resolved by ResolveCompanyContext) and checks it against
 * the requested permission in App\Support\Permissions. Must run after
 * auth:sanctum + company.context.
 *
 * Usage: ->middleware('permission:plannings.manage')
 */
class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $context = CompanyContext::current();
        $roleSlugs = $context?->roles() ?? [];

        if (! Permissions::allowsAny($roleSlugs, $permission)) {
            return response()->json([
                'error' => [
                    'code' => 'FORBIDDEN_ROLE',
                    'message' => 'Your role does not allow this action.',
                    'required_permission' => $permission,
                ],
            ], 403);
        }

        return $next($request);
    }
}
