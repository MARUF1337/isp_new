<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class OltDevice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'host',
        'snmp_port',
        'web_protocol',
        'web_port',
        'telnet_port',
        'snmp_community',
        'snmp_version',
        'brand',
        'model',
        'firmware_version',
        'zone_id',
        'location',
        'description',
        'is_enabled',
        'is_online',
        'last_connected_at',
        'ports',
    ];

    protected $casts = [
        'snmp_port' => 'integer',
        'web_port' => 'integer',
        'telnet_port' => 'integer',
        'is_enabled' => 'boolean',
        'is_online' => 'boolean',
        'last_connected_at' => 'datetime',
        'ports' => 'array',
    ];

    public function zone(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function onus(): HasMany
    {
        return $this->hasMany(OnuDevice::class, 'olt_id');
    }

    public function scopeOnline($query)
    {
        return $query->where('is_online', true);
    }

    public function scopeByBrand($query, string $brand)
    {
        return $query->where('brand', $brand);
    }
}
