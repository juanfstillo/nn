<?php

declare(strict_types=1);

namespace App\Http\Resources\Planner;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * JSON resource for Planner document tasks list (flat list with meta).
 */
class TaskListResource extends JsonResource
{
    public function __construct($resource)
    {
        parent::__construct($resource);
        static::withoutWrapping();
    }

    public function toArray(Request $request): array
    {
        $items = is_array($this->resource) ? $this->resource : $this->resource->toArray();

        return [
            'data' => $items,
            'meta' => [
                'total' => is_countable($items) ? count($items) : 0,
            ],
        ];
    }
}
