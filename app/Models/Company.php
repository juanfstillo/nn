<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Company extends Model
{
    protected $fillable = [
        'name',
    ];

    public function locations(): BelongsToMany
    {
        return $this->belongsToMany(Location::class, 'company_location')->withTimestamps();
    }
}
