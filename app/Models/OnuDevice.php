<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class OnuDevice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'olt_id',
        'serial_number',
        'pon_port',
        'onu_id',
        'model',
        'firmware_version',
        'customer_id',
        'ip_address',
        'mac_address',
        'rx_power',
        'tx_power',
        'distance',
        'is_online',
        'last_online_at',
        'status_data',
    ];

    protected $casts = [
        'rx_power' => 'decimal:6,2',
        'tx_power' => 'decimal:6,2',
        'distance' => 'integer',
        'is_online' => 'boolean',
        'last_online_at' => 'datetime',
        'status_data' => 'array',
    ];

    public function olt(): BelongsTo
    {
        return $this->belongsTo(OltDevice::class, 'olt_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function scopeOnline($query)
    {
        return $query->where('is_online', true);
    }

    public function scopeByOlt($query, int $oltId)
    {
        return $query->where('olt_id', $oltId);
    }
}