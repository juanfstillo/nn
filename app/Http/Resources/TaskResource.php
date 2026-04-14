<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read int $id
 * @property-read string $name
 * @property-read string $rubro
 * @property-read string $sector
 * @property-read string $subsector
 * @property-read int $frecuencia
 * @property-read int $tiempoPorVez
 */
class TaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->resource['id'],
            'name' => (string) $this->resource['name'],
            'rubro' => (string) $this->resource['rubro'],
            'sector' => (string) $this->resource['sector'],
            'subsector' => (string) $this->resource['subsector'],
            'frecuencia' => (int) $this->resource['frecuencia'],
            'tiempoPorVez' => (int) $this->resource['tiempoPorVez'],
        ];
    }
}
