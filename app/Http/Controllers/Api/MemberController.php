<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CompanyMembership;
use App\Services\MemberException;
use App\Services\MemberService;
use App\Support\CompanyContext;
use App\Support\RoleAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Gestión de miembros de la empresa actual: listar, asignar mails a roles
 * (respetando la cadena de delegación y el cupo de la licencia) y revocar.
 */
final class MemberController extends Controller
{
    public function __construct(
        private readonly MemberService $memberService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $companyId = CompanyContext::requireCompanyId();

        $members = CompanyMembership::query()
            ->where('company_id', $companyId)
            ->with(['user:id,name,email,activated_at', 'role:id,name,slug'])
            ->get()
            ->map(fn (CompanyMembership $m) => [
                'membership_id' => $m->id,
                'user_id' => $m->user_id,
                'name' => $m->user?->name,
                'email' => $m->user?->email,
                'role' => $m->role?->name,
                'role_slug' => $m->role?->slug,
                'activated' => $m->user?->activated_at !== null,
            ])
            ->values();

        $context = CompanyContext::current();

        return response()->json([
            'data' => $members,
            'meta' => [
                // Roles que ESTE usuario puede asignar (para que el front arme el selector).
                'assignable_roles' => RoleAssignment::grantableRoles($context?->roles() ?? []),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $companyId = CompanyContext::requireCompanyId();
        $context = CompanyContext::current();

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'role' => ['required', 'string', Rule::in(array_keys(\App\Support\RoleCatalog::ALL))],
        ]);

        try {
            $result = $this->memberService->assign(
                $companyId,
                $context?->roles() ?? [],
                $validated['role'],
                $validated['email'],
                $validated['name'] ?? null,
            );
        } catch (MemberException $e) {
            throw $e->toResponse();
        }

        return response()->json([
            'data' => [
                'user_id' => $result->user->id,
                'email' => $result->user->email,
                'role' => $result->role->slug,
                'user_created' => $result->userCreated,
                'already_member' => $result->alreadyMember,
                'activated' => $result->user->activated_at !== null,
                // Token de activación: en prod se envía por mail. Acá se devuelve
                // para poder completar/probar el flujo sin mailer configurado.
                'invitation_token' => $result->invitationToken,
            ],
        ], 201);
    }

    public function destroy(Request $request, int $membership): Response
    {
        $companyId = CompanyContext::requireCompanyId();
        $context = CompanyContext::current();

        try {
            $this->memberService->revoke($companyId, $context?->roles() ?? [], $membership);
        } catch (MemberException $e) {
            throw $e->toResponse();
        }

        return response()->noContent();
    }
}
