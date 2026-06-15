<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthTokenFromCookie;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Issues Sanctum personal access tokens for API clients (Bearer auth).
 *
 * El navegador recibe además el token en una cookie HttpOnly (`auth_token`),
 * así no necesita guardarlo en JS. El token sigue en el body para clientes que
 * usan Bearer (Postman, dashboard admin, integraciones).
 */
final class AuthTokenController extends Controller
{
    /** Vida de la cookie del navegador, en minutos (7 días). */
    private const COOKIE_TTL = 60 * 24 * 7;

    /**
     * @throws ValidationException
     */
    public function store(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user === null || $user->password === null || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }

        $plainToken = $user->createToken('api')->plainTextToken;

        return response()->json([
            'token_type' => 'Bearer',
            'token' => $plainToken,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ], 200)->withCookie($this->tokenCookie($request, $plainToken));
    }

    /**
     * Cierra sesión: revoca el token actual (sea que vino por cookie o por
     * header Bearer) y borra la cookie del navegador.
     */
    public function destroy(Request $request): JsonResponse
    {
        $bearer = $request->bearerToken();
        if ($bearer !== null) {
            PersonalAccessToken::findToken($bearer)?->delete();
        }

        return response()->json(['message' => 'Logged out.'], 200)
            ->withCookie($this->forgetTokenCookie($request));
    }

    private function tokenCookie(Request $request, string $value): \Symfony\Component\HttpFoundation\Cookie
    {
        // httpOnly = true (JS no lo lee), sameSite = lax (corta CSRF cross-site),
        // secure según el protocolo (true en prod HTTPS, false en local HTTP).
        return cookie(
            AuthTokenFromCookie::COOKIE,
            $value,
            self::COOKIE_TTL,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        );
    }

    private function forgetTokenCookie(Request $request): \Symfony\Component\HttpFoundation\Cookie
    {
        return cookie(
            AuthTokenFromCookie::COOKIE,
            '',
            -1,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        );
    }
}
