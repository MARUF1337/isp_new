<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Notification extends Model
{
    use SoftDeletes;

    protected $table = 'broadcast_notifications';

    protected $fillable = [
        'category',
        'title',
        'message',
        'code',
        'priority',
        'display_type',
        'status',
        'target_audience',
        'start_date',
        'end_date',
        'dismissible',
        'pinned',
        'sort_order',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'dismissible' => 'boolean',
        'pinned' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Check if notification is currently active (within date range and status=active)
     */
    public function isActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        $now = now();
        if ($this->start_date && $now < $this->start_date) {
            return false;
        }
        if ($this->end_date && $now > $this->end_date) {
            return false;
        }
        return true;
    }
}