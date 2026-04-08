<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Operator;
use App\Models\User;
use App\Models\WorkModule;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkModuleService
{
    /**
     * @param  array{scheduled_date?: string|null, date_from?: string|null, date_to?: string|null, operator_id?: int|null}  $filters
     * @return Collection<int, WorkModule>
     */
    public function list(array $filters): Collection
    {
        $query = $this->scopedQuery()->with('operator');

        if (! empty($filters['scheduled_date'])) {
            $query->whereDate('scheduled_date', $filters['scheduled_date']);
        }

        if (! empty($filters['date_from']) && ! empty($filters['date_to'])) {
            $query->whereBetween('scheduled_date', [$filters['date_from'], $filters['date_to']]);
        }

        if (array_key_exists('operator_id', $filters) && $filters['operator_id'] !== null) {
            $this->assertOperatorInTenant((int) $filters['operator_id']);
            $query->where('operator_id', $filters['operator_id']);
        }

        return $query
            ->orderBy('scheduled_date')
            ->orderBy('position')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): WorkModule
    {
        $companyId = $this->tenantCompanyId();

        return WorkModule::query()->create([
            'company_id' => $companyId,
            'scheduled_date' => $data['scheduled_date'],
            'duration_hours' => $data['duration_hours'],
            'operator_id' => $data['operator_id'] ?? null,
            'position' => $data['position'] ?? 0,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $workModuleId, array $data): WorkModule
    {
        $module = $this->findForTenantOrFail($workModuleId);

        $this->assertNoDurationChangeWhenAssigned($module, $data);

        $module->fill($data);
        $module->save();

        return $module->refresh()->load('operator');
    }

    public function delete(int $workModuleId): void
    {
        $module = $this->findForTenantOrFail($workModuleId);

        DB::transaction(function () use ($module) {
            DB::table('assignments')
                ->where('company_id', $module->company_id)
                ->where('work_module_id', $module->id)
                ->update(['work_module_id' => null]);

            $module->delete();
        });
    }

    public function findForTenantOrFail(int $workModuleId): WorkModule
    {
        return $this->scopedQuery()
            ->whereKey($workModuleId)
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertNoDurationChangeWhenAssigned(WorkModule $module, array $data): void
    {
        if (! array_key_exists('duration_hours', $data)) {
            return;
        }

        if ($module->assignments()->exists()) {
            throw ValidationException::withMessages([
                'duration_hours' => ['Cannot change duration while assignments exist.'],
            ]);
        }
    }

    private function assertOperatorInTenant(int $operatorId): void
    {
        Operator::query()
            ->forCompany($this->tenantCompanyId())
            ->whereKey($operatorId)
            ->firstOrFail();
    }

    /**
     * @return Builder<WorkModule>
     */
    private function scopedQuery(): Builder
    {
        return WorkModule::query()->forCompany($this->tenantCompanyId());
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
