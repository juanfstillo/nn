<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;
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

    /** Vida de la cookie de sesión del navegador, en minutos (7 días). */
    public const TTL_MINUTES = 60 * 24 * 7;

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

    /**
     * Cookie HttpOnly con el token de sesión (definición única, la usan login
     * y activación). SameSite=Lax corta CSRF cross-site; Secure según el
     * protocolo (true en HTTPS prod, false en local HTTP).
     */
    public static function make(Request $request, string $value): Cookie
    {
        return cookie(self::COOKIE, $value, self::TTL_MINUTES, '/', null, $request->isSecure(), true, false, 'lax');
    }

    /**
     * Cookie vencida para cerrar sesión.
     */
    public static function forget(Request $request): Cookie
    {
        return cookie(self::COOKIE, '', -1, '/', null, $request->isSecure(), true, false, 'lax');
    }
}
