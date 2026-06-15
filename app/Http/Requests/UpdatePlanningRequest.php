<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Operator;
use App\Models\Planning;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdatePlanningRequest extends FormRequest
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
        $companyId = \App\Support\CompanyContext::current()?->companyId();

        return [
            'name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'date_from' => ['sometimes', 'date'],
            'date_to' => ['sometimes', 'date'],
            'status' => ['sometimes', 'string', 'max:64'],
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
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $companyId = \App\Support\CompanyContext::current()?->companyId();
            if ($companyId === null) {
                return;
            }

            $planningId = (int) $this->route('planning');
            $planning = Planning::query()
                ->forCompany($companyId)
                ->whereKey($planningId)
                ->first();

            if ($planning === null) {
                return;
            }

            $from = $this->input('date_from') !== null
                ? $this->date('date_from')
                : $planning->date_from;
            $to = $this->input('date_to') !== null
                ? $this->date('date_to')
                : $planning->date_to;

            if ($from !== null && $to !== null && $from->gt($to)) {
                $validator->errors()->add('date_to', 'The date to must be on or after date from.');
            }
        });
    }
}
