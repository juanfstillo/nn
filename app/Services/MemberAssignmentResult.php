<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Role;
use App\Models\User;

/**
 * Resultado de asignar un miembro a un rol.
 */
final class MemberAssignmentResult
{
    public function __construct(
        public readonly User $user,
        public readonly Role $role,
        public readonly bool $userCreated,
        public readonly bool $alreadyMember,
        public readonly ?string $invitationToken,
    ) {}
}
