<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Planning;
use App\Models\WorkModule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StorePlanningWorkModuleRequest extends FormRequest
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
            'functional_name' => ['required', 'string', 'max:255'],
            'scheduled_date' => ['required', 'date'],
            'duration_hours' => [
                'required',
                'integer',
                Rule::in([WorkModule::DURATION_FOUR_HOURS, WorkModule::DURATION_EIGHT_HOURS]),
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

            $planning = Planning::query()
                ->forCompany($companyId)
                ->whereKey((int) $this->route('planning'))
                ->first();

            if ($planning === null) {
                return;
            }

            $scheduled = $this->date('scheduled_date');
            if ($scheduled === null) {
                return;
            }

            $from = $planning->date_from->copy()->startOfDay();
            $to = $planning->date_to->copy()->startOfDay();
            $d = $scheduled->copy()->startOfDay();

            if ($d->lt($from) || $d->gt($to)) {
                $validator->errors()->add(
                    'scheduled_date',
                    'The scheduled date must be between the planning start and end dates.',
                );
            }
        });
    }
}
