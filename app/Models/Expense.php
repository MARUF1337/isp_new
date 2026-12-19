<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'expense_number',
        'category',
        'amount',
        'expense_date',
        'vendor_name',
        'receipt_number',
        'receipt_path',
        'description',
        'approved_by',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:12,2',
        'expense_date' => 'date',
    ];

    public function approver(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function scopeByDate($query, string $start, string $end)
    {
        return $query->whereBetween('expense_date', [$start, $end]);
    }

    public function getFormattedNumberAttribute(): string
    {
        return 'EXP-' . $this->expense_date->format('Ym') . '-' . str_pad($this->id, 5, '0', STR_PAD_LEFT);
    }
}