<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Accepts JSON body for plan import. Structural validation is performed by {@see \App\Services\Planner\PlanJsonSchemaValidator}.
 */
class PlanImportRequest extends FormRequest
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
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public function importPayload(): array
    {
        $data = $this->json()->all();

        return is_array($data) ? $data : [];
    }
}
