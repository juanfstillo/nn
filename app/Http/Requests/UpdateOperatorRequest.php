<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateOperatorRequest extends FormRequest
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
        $operatorId = (int) $this->route('operator');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('operators', 'email')
                    ->ignore($operatorId)
                    ->where(function ($query) use ($companyId) {
                        return $query->where('company_id', $companyId)->whereNull('deleted_at');
                    }),
            ],
            'dni' => ['sometimes', 'required', 'string', 'max:64'],
            'phone' => ['nullable', 'string', 'max:64'],
            'status' => ['sometimes', 'string', Rule::in(['active', 'inactive'])],
        ];
    }
}
