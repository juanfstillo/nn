<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\WorkModule
 */
class WorkModuleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'planning_id' => $this->planning_id,
            'functional_name' => $this->functional_name,
            'scheduled_date' => $this->scheduled_date?->format('Y-m-d'),
            'duration_hours' => $this->duration_hours,
            'operator_id' => $this->operator_id,
            'position' => $this->position,
            'operator' => $this->when(
                $this->relationLoaded('operator'),
                fn () => $this->operator !== null ? new OperatorResource($this->operator) : null
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
