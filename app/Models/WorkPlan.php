<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkPlan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'company_id',
        'work_plan_type_id',
        'name',
        'executed_from',
        'executed_to',
        'source_document_id',
        'source_ingestion_id',
        'source_snapshot_id',
    ];

    protected $casts = [
        'executed_from' => 'date',
        'executed_to' => 'date',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function workPlanType(): BelongsTo
    {
        return $this->belongsTo(WorkPlanType::class);
    }

    public function planItems(): HasMany
    {
        return $this->hasMany(PlanItem::class);
    }
}
