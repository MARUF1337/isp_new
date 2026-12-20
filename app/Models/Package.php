<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Package extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'name_bn',
        'color',
        'router_id',
        'router_profile_id',
        'connection_type',
        'download_speed',
        'upload_speed',
        'monthly_price',
        'otc',
        'reseller_price',
        'installation_charge',
        'validity',
        'validity_hour',
        'validity_unit',
        'volume',
        'privacy',
        'discount_percentage',
        'vat_percentage',
        'description',
        'is_active',
        'show_in_portal',
        'sort_order',
    ];

    protected $casts = [
        'monthly_price' => 'decimal:12,2',
        'reseller_price' => 'decimal:12,2',
        'installation_charge' => 'decimal:12,2',
        'discount_percentage' => 'decimal:5,2',
        'vat_percentage' => 'decimal:5,2',
        'download_speed' => 'integer',
        'upload_speed' => 'integer',
        'validity' => 'integer',
        'is_active' => 'boolean',
        'show_in_portal' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function routerProfile(): BelongsTo
    {
        return $this->belongsTo(RouterProfile::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function getSpeedDisplayAttribute(): string
    {
        $download = $this->download_speed;
        $upload = $this->upload_speed;
        
        $dlUnit = 'Kbps';
        $ulUnit = 'Kbps';
        
        if ($download >= 1000000) {
            $download = round($download / 1000000, 2);
            $dlUnit = 'Gbps';
        } elseif ($download >= 1000) {
            $download = round($download / 1000, 2);
            $dlUnit = 'Mbps';
        }
        
        if ($upload >= 1000000) {
            $upload = round($upload / 1000000, 2);
            $ulUnit = 'Gbps';
        } elseif ($upload >= 1000) {
            $upload = round($upload / 1000, 2);
            $ulUnit = 'Mbps';
        }
        
        return "{$download}{$dlUnit} / {$upload}{$ulUnit}";
    }

    public function getValidityDisplayAttribute(): string
    {
        return $this->validity . ' ' . ucfirst($this->validity_unit);
    }

    public function getTotalBillAttribute(): float
    {
        return $this->monthly_price + $this->installation_charge;
    }
}