<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkPlanType extends Model
{
    protected $fillable = [
        'name',
        'slug',
    ];

    public function workPlans(): HasMany
    {
        return $this->hasMany(WorkPlan::class);
    }
}
