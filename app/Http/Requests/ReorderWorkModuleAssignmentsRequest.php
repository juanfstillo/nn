<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\WorkModule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Validator;

/**
 * Reordenación Tetris: el payload debe listar **todos** los assignments activos del módulo, exactamente una vez.
 */
class ReorderWorkModuleAssignmentsRequest extends FormRequest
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

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ordered_assignment_ids' => ['required', 'array', 'min:1'],
            'ordered_assignment_ids.*' => ['required', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $ids = $this->input('ordered_assignment_ids', []);
            if (! is_array($ids)) {
                return;
            }
            $normalized = array_map(static fn ($v) => (int) $v, $ids);
            if (count($normalized) !== count(array_unique($normalized))) {
                $validator->errors()->add(
                    'ordered_assignment_ids',
                    'Duplicate assignment ids are not allowed.',
                );
            }
        });
    }
}
