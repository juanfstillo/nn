<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkModule extends Model
{
    use SoftDeletes;

    public const DURATION_FOUR_HOURS = 4;

    public const DURATION_EIGHT_HOURS = 8;

    protected $fillable = [
        'company_id',
        'functional_name',
        'planning_id',
        'scheduled_date',
        'duration_hours',
        'operator_id',
        'position',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
        'duration_hours' => 'integer',
        'position' => 'integer',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function planning(): BelongsTo
    {
        return $this->belongsTo(Planning::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    /**
     * @param  Builder<WorkModule>  $query
     * @return Builder<WorkModule>
     */
    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }
}
