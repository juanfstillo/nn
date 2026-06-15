<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CompanyMembership;
use App\Models\CompanyRoleQuota;
use App\Models\Role;
use App\Models\User;
use App\Models\UserInvitation;
use App\Support\RoleAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Gestión de miembros de una empresa: asignar un mail a un rol respetando la
 * cadena de delegación (quién puede asignar qué) y el cupo de la licencia, y
 * revocar membresías. Reutiliza la activación por token (UserInvitation).
 */
final class MemberService
{
    public const INVITE_TTL_DAYS = 7;

    /**
     * Resultado de asignar un miembro.
     */
    public function assign(
        int $companyId,
        array $assignerRoles,
        string $targetRoleSlug,
        string $email,
        ?string $name,
    ): MemberAssignmentResult {
        if (! RoleAssignment::canAssign($assignerRoles, $targetRoleSlug)) {
            throw new MemberException('MEMBER_ROLE_FORBIDDEN', "Your role cannot assign '{$targetRoleSlug}'.", 403);
        }

        $role = Role::query()->where('slug', $targetRoleSlug)->first();
        if ($role === null) {
            throw new MemberException('INVALID_ROLE_SLUG', "Unknown role '{$targetRoleSlug}'.", 422);
        }

        return DB::transaction(function () use ($companyId, $role, $email, $name) {
            $this->assertQuotaAvailable($companyId, (int) $role->id);

            $user = User::query()->where('email', $email)->first();
            $isNewUser = $user === null;

            if ($isNewUser) {
                $user = User::query()->create([
                    'name' => $name ?? $email,
                    'email' => $email,
                    'password' => null,
                    'company_id' => $companyId,
                ]);
            }

            $membership = CompanyMembership::withTrashed()->firstOrNew([
                'user_id' => $user->id,
                'role_id' => $role->id,
                'company_id' => $companyId,
            ]);

            $alreadyMember = $membership->exists && ! $membership->trashed();

            if ($membership->trashed()) {
                $membership->restore();
            } elseif (! $membership->exists) {
                $membership->save();
            }

            // Sólo invitamos si el usuario aún no activó su cuenta (sin password).
            $invitationToken = null;
            if ($user->password === null) {
                $invitationToken = $this->issueInvitation($user);
            }

            return new MemberAssignmentResult($user, $role, $isNewUser, $alreadyMember, $invitationToken);
        });
    }

    public function revoke(int $companyId, array $assignerRoles, int $membershipId): void
    {
        $membership = CompanyMembership::query()
            ->where('company_id', $companyId)
            ->whereKey($membershipId)
            ->with('role')
            ->first();

        if ($membership === null) {
            throw new MemberException('MEMBER_NOT_FOUND', 'Membership not found in this company.', 404);
        }

        $roleSlug = $membership->role?->slug ?? '';
        if (! RoleAssignment::canAssign($assignerRoles, $roleSlug)) {
            throw new MemberException('MEMBER_ROLE_FORBIDDEN', "Your role cannot revoke '{$roleSlug}'.", 403);
        }

        $membership->delete();
    }

    private function assertQuotaAvailable(int $companyId, int $roleId): void
    {
        $quota = CompanyRoleQuota::query()
            ->where('company_id', $companyId)
            ->where('role_id', $roleId)
            ->value('quota');

        // Sin cupo definido para el rol → sin límite (decisión a revisar).
        if ($quota === null) {
            return;
        }

        $used = CompanyMembership::query()
            ->where('company_id', $companyId)
            ->where('role_id', $roleId)
            ->count();

        if ($used >= (int) $quota) {
            throw new MemberException('MEMBER_QUOTA_EXCEEDED', 'No seats left for this role in the license.', 422);
        }
    }

    /**
     * Crea (o renueva) el token de activación y lo devuelve en plano.
     * El delivery por mail queda pendiente del proveedor; por ahora se loguea.
     */
    private function issueInvitation(User $user): string
    {
        $plain = Str::random(48);

        UserInvitation::query()->updateOrCreate(
            ['user_id' => $user->id, 'accepted_at' => null],
            [
                'token_hash' => hash('sha256', $plain),
                'expires_at' => now()->addDays(self::INVITE_TTL_DAYS),
            ],
        );

        logger()->info('member.invitation_issued', [
            'user_id' => $user->id,
            'email' => $user->email,
        ]);

        return $plain;
    }

    /**
     * Activa una cuenta invitada con su token y password elegido.
     */
    public function activate(string $token, string $password): User
    {
        $invitation = UserInvitation::query()
            ->where('token_hash', hash('sha256', $token))
            ->first();

        if ($invitation === null || ! $invitation->isUsable()) {
            throw new MemberException('INVALID_ACTIVATION_TOKEN', 'The activation token is invalid or expired.', 422);
        }

        return DB::transaction(function () use ($invitation, $password) {
            $user = $invitation->user;
            $user->password = Hash::make($password);
            $user->activated_at = now();
            $user->save();

            $invitation->accepted_at = now();
            $invitation->save();

            return $user;
        });
    }
}
