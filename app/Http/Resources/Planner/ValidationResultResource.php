<?php

declare(strict_types=1);

namespace App\Http\Resources\Planner;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON resource for Planner validate endpoint response.
 */
class ValidationResultResource extends JsonResource
{
    /**
     * @param  array{is_valid: bool, errors: array, warnings: array}  $resource
     */
    public function toArray(Request $request): array
    {
        return [
            'is_valid' => $this->resource['is_valid'],
            'errors' => $this->resource['errors'],
            'warnings' => $this->resource['warnings'],
        ];
    }
}
