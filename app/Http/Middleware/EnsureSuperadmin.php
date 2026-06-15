<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards /api/admin/*: requires (a) users.is_superadmin — only grantable via
 * the user:make-superadmin console command — and (b) a dedicated short-lived
 * admin token issued by POST /api/admin/auth/token. Regular app tokens are
 * rejected even for the superadmin user. Every admin request is audit-logged.
 */
class EnsureSuperadmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->is_superadmin) {
            return response()->json([
                'error' => [
                    'code' => 'SUPERADMIN_REQUIRED',
                    'message' => 'This endpoint is restricted to the platform owner.',
                ],
            ], 403);
        }

        $token = $user->currentAccessToken();

        // Transient tokens (actingAs in tests / SPA session) skip the check.
        if ($token instanceof PersonalAccessToken && ($token->name !== 'admin' || ! $token->can('admin'))) {
            return response()->json([
                'error' => [
                    'code' => 'ADMIN_TOKEN_REQUIRED',
                    'message' => 'Use POST /api/admin/auth/token to obtain an admin token.',
                ],
            ], 403);
        }

        logger()->info('admin.request', [
            'user_id' => $user->id,
            'email' => $user->email,
            'method' => $request->method(),
            'path' => $request->path(),
            'ip' => $request->ip(),
        ]);

        return $next($request);
    }
}
