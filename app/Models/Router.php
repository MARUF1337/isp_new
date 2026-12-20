<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Router extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'identity',
        'host',
        'dns_name',
        'protocol',
        'port',
        'winbox_port',
        'web_port',
        'username',
        'password_encrypted',
        'routeros_version',
        'board_name',
        'zone_id',
        'location',
        'description',
        'connection_timeout',
        'is_enabled',
        'is_online',
        'last_connected_at',
        'last_sync_at',
        'system_info',
        'interfaces',
        'ip_addresses',
    ];

    protected $casts = [
        'port' => 'integer',
        'connection_timeout' => 'integer',
        'is_enabled' => 'boolean',
        'is_online' => 'boolean',
        'last_connected_at' => 'datetime',
        'last_sync_at' => 'datetime',
        'system_info' => 'array',
        'interfaces' => 'array',
        'ip_addresses' => 'array',
    ];

    // Relationships
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function routerProfiles(): HasMany
    {
        return $this->hasMany(RouterProfile::class);
    }

    public function syncLogs(): HasMany
    {
        return $this->hasMany(RouterSyncLog::class);
    }

    // Accessors
    public function getIsApiAttribute(): bool
    {
        return $this->protocol === 'api';
    }

    public function getHasSslAttribute(): bool
    {
        return $this->protocol === 'api-ssl';
    }

    public function getFormattedHostAttribute(): string
    {
        return $this->protocol === 'api-ssl' 
            ? 'tls://' . $this->host . ':' . $this->port 
            : $this->host . ':' . $this->port;
    }

    public function getOnlineStatusAttribute(): string
    {
        return $this->is_online ? 'Online' : 'Offline';
    }
}
