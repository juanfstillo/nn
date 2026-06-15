<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Planning;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class DuplicatePlanningRequest extends FormRequest
{
    public function authorize(): bool
    {
        $companyId = \App\Support\CompanyContext::current()?->companyId();
        if ($companyId === null) {
            return false;
        }

        return Planning::query()
            ->forCompany($companyId)
            ->whereKey((int) $this->route('planning'))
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
                'message' => 'Planning not found.',
            ],
        ], 404));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
        ];
    }
}
