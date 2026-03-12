<?php

declare(strict_types=1);

namespace App\Http\Resources\Planner;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON resource for Planner document summary endpoint.
 */
class DocumentSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'company_name' => $this->resource['company_name'],
            'company_size' => $this->resource['company_size'],
            'contact_name' => $this->resource['contact_name'],
            'sector_count' => $this->resource['sector_count'],
            'subsector_count' => $this->resource['subsector_count'],
            'task_count' => $this->resource['task_count'],
            'total_estimated_seconds' => $this->resource['total_estimated_seconds'],
        ];
    }
}
