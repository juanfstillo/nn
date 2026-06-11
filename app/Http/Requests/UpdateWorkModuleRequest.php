<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Operator;
use App\Models\WorkModule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateWorkModuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return \App\Support\CompanyContext::current()?->companyId() !== null;
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->json([
            'error' => [
                'code' => 'COMPANY_REQUIRED',
                'message' => 'Authenticated user has no company assigned.',
            ],
        ], 403));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = \App\Support\CompanyContext::current()?->companyId();

        return [
            'functional_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'duration_hours' => [
                'sometimes',
                'integer',
                Rule::in([WorkModule::DURATION_FOUR_HOURS, WorkModule::DURATION_EIGHT_HOURS]),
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
            'position' => ['sometimes', 'integer', 'min:0'],
            'planning_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('plannings', 'id')->where(function ($query) use ($companyId) {
                    return $query
                        ->where('company_id', $companyId)
                        ->whereNull('deleted_at');
                }),
            ],
        ];
    }
}
