<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Reseller extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'reseller_id',
        'name',
        'name_bn',
        'contact_person',
        'phone',
        'email',
        'address',
        'zone_id',
        'commission_percentage',
        'balance',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'commission_percentage' => 'decimal:2',
        'balance' => 'decimal:15,2',
        'is_active' => 'boolean',
    ];

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}