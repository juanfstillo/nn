<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base request for endpoints that accept the full Planner JSON payload.
 * Ensures payload is present and is an array (structural minimum).
 */
class PlannerPayloadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'mail' => ['sometimes', 'nullable', 'string'],
            'name' => ['sometimes', 'nullable', 'string'],
            'phone' => ['sometimes', 'nullable'],
            'companyName' => ['sometimes', 'nullable', 'string'],
            'companySize' => ['sometimes', 'nullable', 'string'],
            'factura' => ['sometimes', 'nullable', 'boolean'],
            'emailFactura' => ['sometimes', 'nullable', 'string', 'email'],
            'sectors' => ['required', 'array'],
            'sectors.*.name' => ['required', 'string'],
            'sectors.*.subsectors' => ['required', 'array'],
            'sectors.*.subsectors.*.name' => ['required', 'string'],
            'sectors.*.subsectors.*.tasks' => ['required', 'array'],
        ];
    }
}
