<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Operator;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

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
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Operator
    {
        $companyId = $this->tenantCompanyId();

        return Operator::query()->create([
            'company_id' => $companyId,
            'name' => $data['name'],
            'email' => $data['email'],
            'dni' => $data['dni'],
            'phone' => $data['phone'] ?? null,
            'status' => $data['status'] ?? Operator::STATUS_ACTIVE,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $operatorId, array $data): Operator
    {
        $operator = $this->findForTenantOrFail($operatorId);

        $operator->fill($data);
        $operator->save();

        return $operator->refresh();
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

    /**
     * @return Builder<Operator>
     */
    private function scopedQuery(): Builder
    {
        return Operator::query()->where('company_id', $this->tenantCompanyId());
    }

    private function tenantCompanyId(): int
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user === null || $user->company_id === null) {
            throw new AuthorizationException('Company scope required.');
        }

        return (int) $user->company_id;
    }
}
