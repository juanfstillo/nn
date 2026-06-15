<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Issues short-lived (1 hour) admin tokens for the platform owner. Regular
 * app tokens do not work on /api/admin/* — see EnsureSuperadmin.
 */
final class AdminAuthController extends Controller
{
    private const TOKEN_TTL_MINUTES = 60;

    public function store(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();

        // Uniform 401 for every failure: do not reveal whether the email
        // exists or whether the account is a superadmin.
        if (
            $user === null
            || $user->password === null
            || ! Hash::check($credentials['password'], $user->password)
            || ! $user->is_superadmin
        ) {
            return response()->json([
                'message' => 'Invalid credentials.',
            ], 401);
        }

        $expiresAt = now()->addMinutes(self::TOKEN_TTL_MINUTES);
        $plainToken = $user->createToken('admin', ['admin'], $expiresAt)->plainTextToken;

        return response()->json([
            'token_type' => 'Bearer',
            'token' => $plainToken,
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ], 200);
    }
}
