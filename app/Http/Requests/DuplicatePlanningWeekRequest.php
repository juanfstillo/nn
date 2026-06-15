<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Planning;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class DuplicatePlanningWeekRequest extends FormRequest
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
            'date_from' => ['sometimes', 'nullable', 'date', 'required_with:date_to'],
            'date_to' => ['sometimes', 'nullable', 'date', 'required_with:date_from', 'after_or_equal:date_from'],
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'copy_operators' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array{
     *     date_from?: string|null,
     *     date_to?: string|null,
     *     name?: string|null,
     *     copy_operators?: bool|null
     * }
     */
    public function duplicationInput(): array
    {
        /** @var array<string, mixed> $validated */
        $validated = $this->validated();

        $out = [
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'name' => $validated['name'] ?? null,
        ];

        if (array_key_exists('copy_operators', $validated)) {
            $out['copy_operators'] = (bool) $validated['copy_operators'];
        }

        return $out;
    }
}
