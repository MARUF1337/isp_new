<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'invoice_number',
        'service_expires_at',
        'customer_id',
        'package_id',
        'billing_period_start',
        'billing_period_end',
        'monthly_price',
        'discount_amount',
        'vat_amount',
        'installation_charge',
        'previous_due',
        'total_amount',
        'paid_amount',
        'due_amount',
        'status',
        'billing_type',
        'due_date',
        'promise_to_pay_date',
        'grace_period_days',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'service_expires_at' => 'datetime',
        'monthly_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'vat_amount' => 'decimal:2',
        'installation_charge' => 'decimal:2',
        'previous_due' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'billing_period_start' => 'date',
        'billing_period_end' => 'date',
        'due_date' => 'date',
        'promise_to_pay_date' => 'date',
        'grace_period_days' => 'integer',
    ];

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function package(): BelongsTo { return $this->belongsTo(Package::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
    public function transactions(): HasMany { return $this->hasMany(Transaction::class); }

    public function getIsOverdueAttribute(): bool
    {
        return $this->status === 'overdue' || 
               ($this->status === 'unpaid' && $this->due_date && $this->due_date->isPast());
    }

    public function getFormattedNumberAttribute(): string
    {
        return 'INV-' . $this->billing_period_start->format('Ym') . '-' . str_pad($this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match($this->status) {
            'paid' => 'bg-green-100 text-green-800',
            'partially_paid' => 'bg-yellow-100 text-yellow-800',
            'unpaid' => 'bg-red-100 text-red-800',
            'overdue' => 'bg-red-200 text-red-900',
            'cancelled' => 'bg-gray-100 text-gray-800',
            default => 'bg-gray-100 text-gray-800',
        };
    }
}