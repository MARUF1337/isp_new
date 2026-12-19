<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Zone extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'name_bn',
        'description',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function routers(): HasMany
    {
        return $this->hasMany(Router::class);
    }

    public function resellers(): HasMany
    {
        return $this->hasMany(Reseller::class);
    }

    public function subZones(): HasMany
    {
        return $this->hasMany(SubZone::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }
}