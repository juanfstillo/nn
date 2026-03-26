<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlanItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'work_plan_id',
        'area_id',
        'sub_task_id',
        'measure_value',
        'unit_of_measure_id',
    ];

    protected $casts = [
        'measure_value' => 'decimal:2',
    ];

    public function workPlan(): BelongsTo
    {
        return $this->belongsTo(WorkPlan::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function subTask(): BelongsTo
    {
        return $this->belongsTo(SubTask::class);
    }
}
