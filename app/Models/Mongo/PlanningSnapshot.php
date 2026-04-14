<?php

declare(strict_types=1);

namespace App\Models\Mongo;

use MongoDB\Laravel\Eloquent\Model;

/**
 * Operational planning state snapshot (MongoDB).
 *
 * @property int $company_id
 * @property int $planning_id
 * @property string $date_from
 * @property string $date_to
 * @property array<string, mixed> $snapshot
 * @property \Illuminate\Support\Carbon $created_at
 */
class PlanningSnapshot extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'planning_snapshots';

    public $timestamps = false;

    protected $fillable = [
        'company_id',
        'planning_id',
        'date_from',
        'date_to',
        'snapshot',
        'created_at',
    ];

    protected $casts = [
        'snapshot' => 'array',
        'company_id' => 'integer',
        'planning_id' => 'integer',
        'created_at' => 'datetime',
    ];
}
