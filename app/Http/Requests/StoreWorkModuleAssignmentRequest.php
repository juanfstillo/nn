<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Assignment;
use App\Models\Operator;
use App\Models\WorkModule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

/**
 * Alta manual de assignment sobre un work module.
 *
 * El campo HTTP `task_id` se mantiene por compatibilidad con el frontend; semánticamente es el id
 * de `sub_tasks` (unidad operativa seleccionable en el calendario / "Tetris").
 */
class StoreWorkModuleAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $companyId = \App\Support\CompanyContext::current()?->companyId();
        if ($companyId === null) {
            return false;
        }

        return WorkModule::query()
            ->forCompany($companyId)
            ->whereKey((int) $this->route('work_module'))
            ->exists();
    }

    protected function failedAuthorization(): void
    {
        if (\App\Support\CompanyContext::current()?->companyId() === null) {
            throw new HttpResponseException(response()->json([
                'error' => [
                    'code' => 'COMPANY_REQUIRED',
                    'message' => 'Authenticated user has no company assigned.',
                ],
            ], 403));
        }

        throw new HttpResponseException(response()->json([
            'error' => [
                'code' => 'NOT_FOUND',
                'message' => 'Work module not found.',
            ],
        ], 404));
    }

    protected function prepareForValidation(): void
    {
        $companyId = \App\Support\CompanyContext::current()?->companyId();
        if ($companyId === null) {
            return;
        }

        $module = WorkModule::query()
            ->forCompany($companyId)
            ->whereKey((int) $this->route('work_module'))
            ->with('planning')
            ->first();

        if ($module?->planning?->operator_id !== null && ! $this->filled('operator_id')) {
            $this->merge(['operator_id' => $module->planning->operator_id]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = \App\Support\CompanyContext::current()?->companyId();

        return [
            // Catálogo operativo: `sub_tasks.id` (ver docblock de la clase).
            'task_id' => [
                'required',
                'integer',
                Rule::exists('sub_tasks', 'id')->where(function ($query) use ($companyId) {
                    return $query
                        ->whereNull('deleted_at')
                        ->whereExists(function ($sub) use ($companyId) {
                            $sub->selectRaw('1')
                                ->from('plan_items')
                                ->join('work_plans', 'work_plans.id', '=', 'plan_items.work_plan_id')
                                ->whereColumn('plan_items.sub_task_id', 'sub_tasks.id')
                                ->where('work_plans.company_id', $companyId)
                                ->whereNull('plan_items.deleted_at')
                                ->whereNull('work_plans.deleted_at');
                        });
                }),
            ],
            'operator_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('operators', 'id')->where(function ($query) use ($companyId) {
                    return $query
                        ->where('company_id', $companyId)
                        ->where('status', Operator::STATUS_ACTIVE)
                        ->whereNull('deleted_at');
                }),
            ],
            'periodicity_type' => [
                'sometimes',
                'nullable',
                'string',
                Rule::in(Assignment::PERIODICITY_TYPES),
            ],
            'color_hex' => [
                'sometimes',
                'nullable',
                'string',
                'regex:/^#[0-9A-Fa-f]{6}$/',
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $companyId = \App\Support\CompanyContext::current()?->companyId();
            if ($companyId === null) {
                return;
            }

            $module = WorkModule::query()
                ->forCompany($companyId)
                ->whereKey((int) $this->route('work_module'))
                ->with('planning')
                ->first();

            if ($module === null) {
                return;
            }

            $isDraftPlanning = $module->planning !== null && (string) $module->planning->status === 'draft';
            if ($isDraftPlanning) {
                return;
            }

            if (! $this->filled('operator_id')) {
                $validator->errors()->add(
                    'operator_id',
                    'An operator is required (assign an operator to the planning or pass operator_id).',
                );
            }
        });
    }
}
