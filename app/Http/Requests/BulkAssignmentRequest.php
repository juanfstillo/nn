<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Operator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BulkAssignmentRequest extends FormRequest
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
        $companyId = \App\Support\CompanyContext::requireCompanyId();

        return [
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'assignments' => ['required', 'array'],
            'assignments.*.id' => [
                'sometimes',
                'integer',
                Rule::exists('assignments', 'id')->where('company_id', $companyId),
            ],
            'assignments.*.task_id' => [
                'required',
                'integer',
                Rule::exists('tasks', 'id')->whereNull('deleted_at'),
            ],
            'assignments.*.scheduled_date' => ['required', 'date'],
            'assignments.*.operator_id' => [
                'required',
                'integer',
                Rule::exists('operators', 'id')->where(function ($query) use ($companyId) {
                    return $query
                        ->where('company_id', $companyId)
                        ->where('status', Operator::STATUS_ACTIVE)
                        ->whereNull('deleted_at');
                }),
            ],
            'assignments.*.work_module_id' => [
                'nullable',
                'integer',
                Rule::exists('work_modules', 'id')->where(function ($query) use ($companyId) {
                    return $query
                        ->where('company_id', $companyId)
                        ->whereNull('deleted_at');
                }),
            ],
            'assignments.*.sub_task_id' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'assignments.*.sub_task_id.prohibited' => 'Bulk assignments cannot include a sub_task_id.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $from = $this->date('date_from')?->startOfDay();
            $to = $this->date('date_to')?->endOfDay();
            if ($from === null || $to === null) {
                return;
            }

            $assignments = $this->input('assignments', []);
            $seenIds = [];
            $seenNatural = [];

            foreach ($assignments as $i => $row) {
                if (! is_array($row)) {
                    continue;
                }

                $scheduledRaw = $row['scheduled_date'] ?? null;
                if ($scheduledRaw !== null) {
                    $sd = \Carbon\Carbon::parse((string) $scheduledRaw)->startOfDay();
                    if ($sd->lt($from) || $sd->gt($to)) {
                        $validator->errors()->add(
                            "assignments.$i.scheduled_date",
                            'Each scheduled_date must fall between date_from and date_to.'
                        );
                    }
                }

                if (array_key_exists('id', $row) && $row['id'] !== null) {
                    $id = (int) $row['id'];
                    if (isset($seenIds[$id])) {
                        $validator->errors()->add("assignments.$i.id", 'Duplicate assignment id in payload.');
                    }
                    $seenIds[$id] = true;
                } else {
                    $taskId = $row['task_id'] ?? null;
                    if ($taskId !== null && $scheduledRaw !== null) {
                        $natural = ((string) (int) $taskId).'|'.(string) $scheduledRaw;
                        if (isset($seenNatural[$natural])) {
                            $validator->errors()->add(
                                "assignments.$i.task_id",
                                'Duplicate task_id and scheduled_date in payload.'
                            );
                        }
                        $seenNatural[$natural] = true;
                    }
                }
            }
        });
    }
}
