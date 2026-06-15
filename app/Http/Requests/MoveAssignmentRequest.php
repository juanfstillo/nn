<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Assignment;
use App\Models\WorkModule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class MoveAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $companyId = \App\Support\CompanyContext::current()?->companyId();
        if ($companyId === null) {
            return false;
        }

        return Assignment::query()
            ->where('company_id', $companyId)
            ->whereKey((int) $this->route('assignment'))
            ->whereNull('deleted_at')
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
                'message' => 'Assignment not found.',
            ],
        ], 404));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = \App\Support\CompanyContext::current()?->companyId();

        return [
            'work_module_id' => [
                'required',
                'integer',
                Rule::exists('work_modules', 'id')->where(function ($query) use ($companyId) {
                    return $query
                        ->where('company_id', $companyId)
                        ->whereNull('deleted_at');
                }),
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

            $assignment = Assignment::query()
                ->where('company_id', $companyId)
                ->whereKey((int) $this->route('assignment'))
                ->whereNull('deleted_at')
                ->with('workModule')
                ->first();

            if ($assignment === null) {
                return;
            }

            $targetId = (int) $this->input('work_module_id');
            $target = WorkModule::query()
                ->where('company_id', $companyId)
                ->whereKey($targetId)
                ->whereNull('deleted_at')
                ->first();

            if ($target === null) {
                return;
            }

            if ($assignment->work_module_id === null) {
                $validator->errors()->add(
                    'work_module_id',
                    'The assignment must belong to a work module before it can be moved.',
                );

                return;
            }

            if ($assignment->work_module_id === $target->id) {
                return;
            }

            $source = $assignment->workModule;
            if ($source === null) {
                $validator->errors()->add(
                    'work_module_id',
                    'The current work module is no longer available.',
                );

                return;
            }

            if ($source->planning_id === null || $target->planning_id === null
                || (int) $source->planning_id !== (int) $target->planning_id) {
                $validator->errors()->add(
                    'work_module_id',
                    'Source and target work modules must belong to the same planning.',
                );

                return;
            }

            if ($assignment->scheduled_date->format('Y-m-d') !== $target->scheduled_date->format('Y-m-d')) {
                $validator->errors()->add(
                    'work_module_id',
                    'The target work module scheduled date must match the assignment scheduled date.',
                );
            }
        });
    }
}
