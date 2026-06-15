<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permite que el navegador autentique vía una cookie HttpOnly en lugar de
 * guardar el token en JS (localStorage). Si el request no trae header
 * `Authorization` pero sí la cookie del token, la copia al header como Bearer
 * para que Sanctum la resuelva normalmente.
 *
 * Los clientes que mandan `Authorization: Bearer` (Postman, dashboard admin,
 * integraciones) siguen funcionando igual: la cookie es sólo el fallback.
 */
class AuthTokenFromCookie
{
    public const COOKIE = 'auth_token';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->headers->has('Authorization')) {
            $token = $request->cookie(self::COOKIE);

            if (is_string($token) && $token !== '') {
                $request->headers->set('Authorization', 'Bearer '.$token);
            }
        }

        return $next($request);
    }
}
