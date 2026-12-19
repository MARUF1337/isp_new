<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RouterProfile extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'router_id',
        'name',
        'type',
        'attributes',
        'is_managed',
    ];

    protected $casts = [
        'attributes' => 'array',
        'is_managed' => 'boolean',
    ];

    public function router(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class, 'router_profile_id');
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeManaged($query)
    {
        return $query->where('is_managed', true);
    }
}