<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RouterSyncLog extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'router_id',
        'sync_type',
        'direction',
        'status',
        'total_records',
        'success_count',
        'failed_count',
        'skipped_count',
        'details',
        'duration_ms',
        'initiated_by',
    ];

    protected $casts = [
        'details' => 'array',
        'duration_ms' => 'integer',
    ];

    public function router(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function initiator(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeRecent($query, int $limit = 100)
    {
        return $query->latest()->limit($limit)->get();
    }
}