<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'payment_number',
        'customer_id',
        'invoice_id',
        'payment_type',
        'payment_method',
        'amount',
        'gateway_charge',
        'net_amount',
        'transaction_reference',
        'gateway_transaction_id',
        'collected_by',
        'reseller_id',
        'reseller_commission',
        'status',
        'payment_date',
        'notes',
        'gateway_response',
    ];

    protected $casts = [
        'amount' => 'decimal:12,2',
        'gateway_charge' => 'decimal:12,2',
        'net_amount' => 'decimal:12,2',
        'reseller_commission' => 'decimal:12,2',
        'gateway_response' => 'array',
        'payment_date' => 'date',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class);
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByMethod($query, string $method)
    {
        return $query->where('payment_method', $method);
    }

    public function scopeByDate($query, string $start, string $end)
    {
        return $query->whereBetween('payment_date', [$start, $end]);
    }

    public function getFormattedNumberAttribute(): string
    {
        return 'PAY-' . $this->payment_date->format('Ym') . '-' . str_pad($this->id, 5, '0', STR_PAD_LEFT);
    }
}