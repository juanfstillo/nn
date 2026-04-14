<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Services\PlanningSnapshotMapper;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Planning
 */
class PlanningFullResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var \App\Models\Planning $planning */
        $planning = $this->resource;

        return app(PlanningSnapshotMapper::class)->map($planning);
    }
}
