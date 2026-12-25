<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Package extends Model
{
    use SoftDeletes;

    public const CARD_COLORS = [
        '#94a3b8' => 'Slate', '#64748b' => 'Steel', '#78716c' => 'Stone',
        '#ef4444' => 'Red', '#f97316' => 'Orange', '#f59e0b' => 'Amber',
        '#eab308' => 'Yellow', '#84cc16' => 'Lime', '#22c55e' => 'Green',
        '#10b981' => 'Emerald', '#14b8a6' => 'Teal', '#06b6d4' => 'Cyan',
        '#0ea5e9' => 'Sky', '#3b82f6' => 'Blue', '#6366f1' => 'Indigo',
        '#8b5cf6' => 'Violet', '#d946ef' => 'Fuchsia', '#ec4899' => 'Pink',
    ];

    public function cardColors(): array
    {
        $colors = self::CARD_COLORS;
        if ($this->color && preg_match('/^#[a-f0-9]{6}$/i', $this->color)) {
            $color = strtolower($this->color);
            $colors[$color] ??= 'Current color';
        }

        return $colors;
    }

    protected $fillable = [
        'name',
        'name_bn',
        'color',
        'router_id',
        'router_profile_id',
        'connection_type',
        'download_speed',
        'upload_speed',
        'monthly_price',
        'otc',
        'reseller_price',
        'installation_charge',
        'validity',
        'validity_hour',
        'validity_unit',
        'volume',
        'privacy',
        'discount_percentage',
        'vat_percentage',
        'description',
        'is_active',
        'show_in_portal',
        'sort_order',
    ];

    protected $casts = [
        'monthly_price' => 'decimal:2',
        'reseller_price' => 'decimal:2',
        'installation_charge' => 'decimal:2',
        'discount_percentage' => 'decimal:2',
        'vat_percentage' => 'decimal:2',
        'download_speed' => 'integer',
        'upload_speed' => 'integer',
        'validity' => 'integer',
        'is_active' => 'boolean',
        'show_in_portal' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Extract GB value from volume string (e.g., "100GB" -> 100, "Unlimited" -> 0).
     */
    public function getVolumeGb(): int
    {
        if (empty($this->volume) || $this->volume === 'Unlimited') {
            return 0;
        }

        return (int) preg_replace('/[^0-9]/', '', $this->volume);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function routerProfile(): BelongsTo
    {
        return $this->belongsTo(RouterProfile::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function getSpeedDisplayAttribute(): string
    {
        $download = $this->download_speed;
        $upload = $this->upload_speed;

        $dlUnit = 'Kbps';
        $ulUnit = 'Kbps';

        if ($download >= 1000000) {
            $download = round($download / 1000000, 2);
            $dlUnit = 'Gbps';
        } elseif ($download >= 1000) {
            $download = round($download / 1000, 2);
            $dlUnit = 'Mbps';
        }

        if ($upload >= 1000000) {
            $upload = round($upload / 1000000, 2);
            $ulUnit = 'Gbps';
        } elseif ($upload >= 1000) {
            $upload = round($upload / 1000, 2);
            $ulUnit = 'Mbps';
        }

        return "{$download}{$dlUnit} / {$upload}{$ulUnit}";
    }

    public function getValidityDisplayAttribute(): string
    {
        return $this->validityLabel(self::calendarNow());
    }

    public static function calendarNow(): CarbonInterface
    {
        return now(Setting::get('app.timezone', config('app.timezone')));
    }

    public function hasMultiMonthTerm(): bool
    {
        return $this->validity_unit === 'months' && $this->validity > 1;
    }

    public function validityLabel(CarbonInterface $date): string
    {
        $label = match (true) {
            $this->hasMultiMonthTerm() => $this->validity.' months',
            $this->validity_unit === 'months' => 'Monthly ('.$date->daysInMonth.' days)',
            default => $this->validity.' days',
        };

        return $this->validity_hour ? $label.' + '.$this->validity_hour.'h' : $label;
    }

    public function expiryFrom(CarbonInterface $start): CarbonInterface
    {
        if ($this->hasMultiMonthTerm()) {
            return $start->copy()->addMonths($this->validity);
        }

        $days = $this->validity_unit === 'months' ? $start->daysInMonth : $this->validity;

        return $start->copy()->addDays($days);
    }

    public function getTotalBillAttribute(): float
    {
        return $this->monthly_price + $this->installation_charge;
    }
}
