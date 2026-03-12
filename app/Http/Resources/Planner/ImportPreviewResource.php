<?php

declare(strict_types=1);

namespace App\Http\Resources\Planner;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON resource for Planner import-preview endpoint response.
 */
class ImportPreviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'company' => $this->resource['company'],
            'contact' => $this->resource['contact'],
            'summary' => $this->resource['summary'],
            'sectors' => $this->resource['sectors'],
        ];
    }
}
