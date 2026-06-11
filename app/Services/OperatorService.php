<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CompanyMembership;
use App\Models\Operator;
use App\Models\Role;
use App\Models\User;
use App\Support\CompanyContext;
use App\Support\RoleCatalog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class OperatorService
{
    /**
     * @param  array{status?: string|null, search?: string|null}  $filters
     */
    public function paginate(array $filters, ?int $perPage = null): LengthAwarePaginator
    {
        $query = $this->scopedQuery();

        $status = $filters['status'] ?? null;
        if ($status === null || $status === '') {
            $query->where('status', Operator::STATUS_ACTIVE);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        $search = isset($filters['search']) ? trim((string) $filters['search']) : '';
        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('dni', 'like', $term);
            });
        }

        return $query
            ->orderBy('name')
            ->paginate($perPage);
    }

    /**
     * Creates the roster row and provisions its login identity: a user
     * (invited, no password until activation) plus an Operario membership.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Operator
    {
        $companyId = $this->tenantCompanyId();

        return DB::transaction(function () use ($companyId, $data) {
            $user = $this->provisionUser($companyId, $data['name'], $data['email']);

            return Operator::query()->create([
                'company_id' => $companyId,
                'user_id' => $user->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'dni' => $data['dni'],
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'] ?? Operator::STATUS_ACTIVE,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $operatorId, array $data): Operator
    {
        $operator = $this->findForTenantOrFail($operatorId);

        return DB::transaction(function () use ($operator, $data) {
            $operator->fill($data);

            if ($operator->isDirty('email') || $operator->user_id === null) {
                $user = $this->provisionUser(
                    (int) $operator->company_id,
                    $operator->name,
                    $operator->email,
                );
                $operator->user_id = $user->id;
            }

            $operator->save();

            return $operator->refresh();
        });
    }

    public function delete(int $operatorId): void
    {
        $this->findForTenantOrFail($operatorId)->delete();
    }

    public function findForTenantOrFail(int $operatorId): Operator
    {
        return $this->scopedQuery()
            ->whereKey($operatorId)
            ->firstOrFail();
    }

    private function provisionUser(int $companyId, string $name, string $email): User
    {
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => null,
                'company_id' => $companyId,
            ]);
        }

        $operarioRoleId = Role::query()->where('slug', RoleCatalog::OPERARIO)->value('id');

        if ($operarioRoleId !== null) {
            $membership = CompanyMembership::withTrashed()->firstOrNew([
                'user_id' => $user->id,
                'role_id' => $operarioRoleId,
                'company_id' => $companyId,
            ]);

            if ($membership->trashed()) {
                $membership->restore();
            } elseif (! $membership->exists) {
                $membership->save();
            }
        }

        return $user;
    }

    /**
     * @return Builder<Operator>
     */
    private function scopedQuery(): Builder
    {
        return Operator::query()->where('company_id', $this->tenantCompanyId());
    }

    private function tenantCompanyId(): int
    {
        $context = CompanyContext::current();

        if ($context === null) {
            throw new AuthorizationException('Company scope required.');
        }

        return $context->companyId();
    }
}
