<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Defense-in-depth layer for /api/admin/*: when X_ADMIN_KEY is set in the
 * server env, every admin request must carry the matching X-Admin-Key header.
 * When the env is empty/absent (e.g. local dev) the check is skipped.
 */
class VerifyAdminKey
{
    public const HEADER = 'X-Admin-Key';

    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('app.admin_key', '');

        if ($expected !== '') {
            $provided = (string) $request->header(self::HEADER, '');

            // hash_equals: constant-time comparison, immune to timing attacks.
            if ($provided === '' || ! hash_equals($expected, $provided)) {
                return response()->json([
                    'error' => [
                        'code' => 'ADMIN_KEY_INVALID',
                        'message' => 'Missing or invalid admin key.',
                    ],
                ], 403);
            }
        }

        return $next($request);
    }
}
