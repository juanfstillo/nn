<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $fillable = [
        'name',
        'license_expires_at',
        'status',
    ];

    protected $casts = [
        'license_expires_at' => 'date',
    ];

    public function memberships(): HasMany
    {
        return $this->hasMany(CompanyMembership::class);
    }

    public function roleQuotas(): HasMany
    {
        return $this->hasMany(CompanyRoleQuota::class);
    }

    public function hasActiveLicense(): bool
    {
        return $this->status === 'active'
            && ($this->license_expires_at === null || ! $this->license_expires_at->isPast());
    }

    public function locations(): BelongsToMany
    {
        return $this->belongsToMany(Location::class, 'company_location')->withTimestamps();
    }

    public function operators(): HasMany
    {
        return $this->hasMany(Operator::class);
    }

    public function workModules(): HasMany
    {
        return $this->hasMany(WorkModule::class);
    }
}
