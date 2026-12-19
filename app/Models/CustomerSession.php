<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerSession extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'customer_id',
        'router_id',
        'session_id',
        'ip_address',
        'mac_address',
        'caller_id',
        'uptime_seconds',
        'bytes_in',
        'bytes_out',
        'packets_in',
        'packets_out',
        'connected_at',
        'disconnected_at',
        'status',
    ];

    protected $casts = [
        'uptime_seconds' => 'integer',
        'bytes_in' => 'integer',
        'bytes_out' => 'integer',
        'packets_in' => 'integer',
        'packets_out' => 'integer',
        'connected_at' => 'datetime',
        'disconnected_at' => 'datetime',
        'status' => 'array',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function getFormattedUptimeAttribute(): string
    {
        $seconds = $this->uptime_seconds;
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;
        
        return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
    }

    public function getTrafficDisplayAttribute(): string
    {
        $in = ceil($this->bytes_in / 1024 / 1024);
        $out = ceil($this->bytes_out / 1024 / 1024);
        return "{$in} MB / {$out} MB";
    }
}