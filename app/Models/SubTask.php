<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubTask extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'abbreviation',
        'description',
        'method',
    ];

    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'task_sub_task')->withTimestamps();
    }

    public function planItems(): HasMany
    {
        return $this->hasMany(PlanItem::class, 'sub_task_id');
    }
}
