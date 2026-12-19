<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentGateway extends Model
{
    protected $fillable = [
        'name',
        'display_name',
        'display_name_bn',
        'config',
        'gateway_charge_percentage',
        'gateway_charge_fixed',
        'is_sandbox',
        'is_enabled',
        'auto_renew',
        'sort_order',
    ];

    protected $casts = [
        'config' => 'array',
        'gateway_charge_percentage' => 'decimal:5,2',
        'gateway_charge_fixed' => 'decimal:12,2',
        'is_sandbox' => 'boolean',
        'is_enabled' => 'boolean',
        'auto_renew' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeEnabled($query)
    {
        return $query->where('is_enabled', true);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('name', $type);
    }

    public function getIsBkashAttribute(): bool
    {
        return $this->name === 'bkash';
    }

    public function getIsNagadAttribute(): bool
    {
        return $this->name === 'nagad';
    }

    public function getIsRocketAttribute(): bool
    {
        return $this->name === 'rocket';
    }

    /**
     * Credential field names required per gateway (all optional until enabled).
     */
    public function getCredentialFieldsAttribute(): array
    {
        return match ($this->name) {
            'bkash'      => ['app_key', 'app_secret', 'username', 'password'],
            'nagad'      => ['merchant_id', 'private_key'],
            'rocket'     => ['merchant_id', 'username', 'password'],
            'sslcommerz' => ['store_id', 'store_password'],
            'aamarpay'   => ['store_id', 'signature_key'],
            default      => ['api_key'],
        };
    }
}