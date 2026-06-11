<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Operator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StorePlanningRequest extends FormRequest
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
            'name' => ['nullable', 'string', 'max:255'],
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'status' => ['sometimes', 'string', 'max:64'],
            'operator_id' => [
                'nullable',
                'integer',
                Rule::exists('operators', 'id')->where(function ($query) use ($companyId) {
                    return $query
                        ->where('company_id', $companyId)
                        ->where('status', Operator::STATUS_ACTIVE)
                        ->whereNull('deleted_at');
                }),
            ],
        ];
    }
}
