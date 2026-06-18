<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\AuthTokenFromCookie;
use App\Services\MemberException;
use App\Services\MemberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Activación de cuenta invitada: el usuario setea su contraseña con el token
 * que recibió (por mail). Público: el usuario todavía no tiene sesión.
 */
final class AuthActivationController extends Controller
{
    public function __construct(
        private readonly MemberService $memberService,
    ) {}

    public function activate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        try {
            $user = $this->memberService->activate($validated['token'], $validated['password']);
        } catch (MemberException $e) {
            throw $e->toResponse();
        }

        // Emite un token y setea la cookie HttpOnly: el usuario queda logueado
        // tras activar, igual que en el login (el navegador usa la cookie; el
        // body sirve para clientes Bearer).
        $plainToken = $user->createToken('api')->plainTextToken;

        return response()->json([
            'token_type' => 'Bearer',
            'token' => $plainToken,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ], 200)->withCookie(AuthTokenFromCookie::make($request, $plainToken));
    }
}
