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
        'connection_protocol',
        'pon_type',
        'snmp_port',
        'web_protocol',
        'web_port',
        'telnet_port',
        'web_username',
        'web_password',
        'telnet_username',
        'telnet_password',
        'snmp_community',
        'snmp_version',
        'snmp_username',
        'snmp_security_level',
        'snmp_auth_protocol',
        'snmp_auth_password',
        'snmp_privacy_protocol',
        'snmp_privacy_password',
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
        'web_password' => 'encrypted',
        'telnet_password' => 'encrypted',
        'snmp_auth_password' => 'encrypted',
        'snmp_privacy_password' => 'encrypted',
        'snmp_port' => 'integer',
        'web_port' => 'integer',
        'telnet_port' => 'integer',
        'is_enabled' => 'boolean',
        'is_online' => 'boolean',
        'last_connected_at' => 'datetime',
        'ports' => 'array',
    ];

    protected $hidden = [
        'snmp_community',
        'web_password',
        'telnet_password',
        'snmp_auth_password',
        'snmp_privacy_password',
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
