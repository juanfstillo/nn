<?php

declare(strict_types=1);

namespace App\Http\Resources\Planner;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON resource for Planner normalize-preview endpoint response.
 */
class NormalizePreviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'company' => $this->resource['company'],
            'locations' => $this->resource['locations'],
            'areas' => $this->resource['areas'],
            'plan_items' => $this->resource['plan_items'],
        ];
    }
}
