<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

final class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        // ¡LA MAGIA ESTÁ ACÁ! Le preguntamos explícitamente a Sanctum
        $user = auth('sanctum')->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $joinedDate = $user->created_at
            ? ucfirst(Carbon::parse($user->created_at)->translatedFormat('F Y'))
            : 'Unknown';

        $companyName = $user->company ? $user->company->name : 'Unknown';
        $roleName = $user->role ?? 'Unknown';

        $memberships = $user->memberships()
            ->with(['company:id,name', 'role:id,name,slug'])
            ->get()
            ->map(fn ($membership) => [
                'company_id' => $membership->company_id,
                'company' => $membership->company?->name,
                'role' => $membership->role?->name,
                'role_slug' => $membership->role?->slug,
            ])
            ->values();

        return response()->json([
            'data' => [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $roleName,
                'company' => $companyName,
                'joined' => $joinedDate,
                'memberships' => $memberships,
            ]
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        // Y ACÁ TAMBIÉN
        $user = auth('sanctum')->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $validated = $request->validate([
            'current' => ['required', 'string'],
            'new' => ['required', 'string', 'min:6'],
            'confirm' => ['required', 'same:new'],
        ], [
            'confirm.same' => 'The password confirmation field does not match.',
            'new.min' => 'The new password must be at least 6 characters.'
        ]);

        if (! Hash::check($validated['current'], $user->password)) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => [
                    'current' => ['The current password is incorrect.']
                ]
            ], 422);
        }

        $user->password = Hash::make($validated['new']);
        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Password updated successfully.'
        ], 200);
    }
}
