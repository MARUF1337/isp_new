<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Traits\HasRoles;

class Customer extends Model
{
    use HasRoles;
    use SoftDeletes;

    protected $hidden = ['portal_password', 'pppoe_password'];

    protected $fillable = [
        'customer_id',
        'full_name',
        'full_name_bn',
        'pppoe_username',
        'pppoe_password',
        'portal_password',
        'phone_primary',
        'phone_secondary',
        'email',
        'photo_path',
        'address',
        'district',
        'upazila',
        'branch_id',
        'zone_id',
        'sub_zone_id',
        'reseller_id',
        'is_vip',
        'pop_user_id',
        'router_id',
        'package_id',
        'connection_type',
        'registration_date',
        'activation_date',
        'expiration_date',
        'expiration_time',
        'billing_type',
        'billing_date',
        'monthly_bill',
        'installation_charge',
        'discount_amount',
        'previous_due',
        'advance_balance',
        'mac_address',
        'static_ip',
        'onu_serial',
        'olt_id',
        'pon_port',
        'gps_latitude',
        'gps_longitude',
        'documents',
        'notes',
        'status',
        'provisioning_status',
        'last_online_at',
    ];

    protected $casts = [
        'monthly_bill' => 'decimal:2',
        'installation_charge' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'previous_due' => 'decimal:2',
        'advance_balance' => 'decimal:2',
        'documents' => 'array',
        'registration_date' => 'date',
        'activation_date' => 'date',
        'expiration_date' => 'date',
        'billing_date' => 'date',
        'last_online_at' => 'datetime',
    ];

    // Relationships
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function subZone(): BelongsTo
    {
        return $this->belongsTo(SubZone::class);
    }

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(Reseller::class);
    }

    public function routerComment(): string
    {
        return $this->connection_type === 'pppoe'
            ? 'MINJU:'.substr(hash('sha256', 'pppoe:'.$this->customer_id), 0, 24)
            : 'MINJU:'.$this->customer_id;
    }

    public function ownsRouterComment(?string $comment): bool
    {
        return filled($this->customer_id) && in_array($comment, [$this->routerComment(), 'MINJU:'.$this->customer_id], true);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function olt(): BelongsTo
    {
        return $this->belongsTo(OltDevice::class, 'olt_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(CustomerSession::class);
    }

    public function notifications(): MorphMany
    {
        return $this->morphMany(\Illuminate\Notifications\DatabaseNotification::class, 'notifiable');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByRouter($query, int $routerId)
    {
        return $query->where('router_id', $routerId);
    }

    public function scopeByPackage($query, int $packageId)
    {
        return $query->where('package_id', $packageId);
    }

    public function scopeByReseller($query, int $resellerId)
    {
        return $query->where('reseller_id', $resellerId);
    }

    public function scopeDue($query)
    {
        return $query->where('status', 'due');
    }

    public function scopeOnline($query)
    {
        return $query->where('status', 'online');
    }

    public function scopeExpired($query)
    {
        return $query->where('status', 'expired');
    }

    public function scopeLeft($query)
    {
        return $query->where('status', 'left');
    }

    public function scopeSearching($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('full_name', 'like', "%{$term}%")
                ->orWhere('pppoe_username', 'like', "%{$term}%")
                ->orWhere('phone_primary', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%");
        });
    }

    // Accessor
    public function getIsExpiredAttribute(): bool
    {
        return $this->hasExpiredAt(Package::calendarNow());
    }

    public function hasExpiredAt(\Carbon\CarbonInterface $now): bool
    {
        if ($this->status === 'suspended') {
            return true;
        }
        $date = $this->expiration_date?->toDateString();

        return $date && ($date < $now->toDateString() || ($date === $now->toDateString()
            && $this->expiration_time !== null && $this->expiration_time <= $now->format('H:i:s')));
    }

    public function scopeExpiryDue($query, \Carbon\CarbonInterface $now, bool $due = true)
    {
        $date = $now->toDateString();
        $tomorrow = $now->copy()->addDay()->toDateString();
        return $query->where(function ($q) use ($date, $tomorrow, $now, $due) {
            $q->where('expiration_date', $due ? '<' : '>=', $due ? $date : $tomorrow)
                ->orWhere(fn ($sameDay) => $sameDay->where('expiration_date', '>=', $date)
                    ->where('expiration_date', '<', $tomorrow)
                    ->where(function ($time) use ($now, $due) {
                        $time->where('expiration_time', $due ? '<=' : '>', $now->format('H:i:s'));
                        if (!$due) {
                            $time->orWhereNull('expiration_time');
                        }
                    }));
            if (!$due) {
                $q->orWhereNull('expiration_date');
            }
        });
    }

    public function formattedExpiry(string $format): ?string
    {
        if ($this->status === 'suspended' && $this->suspended_at) {
            $at = \Carbon\CarbonImmutable::parse($this->suspended_at);
            if (!$this->expiration_date || $this->expiration_date->toDateString().' '.($this->expiration_time ?: '23:59:59') > $this->suspended_at) {
                return $at->format($format.' H:i');
            }
        }
        return $this->expiration_date?->format($format)
            . ($this->expiration_time ? ' '.substr($this->expiration_time, 0, 5) : '');
    }

    public function getDaysRemainingAttribute(): int
    {
        if (! $this->expiration_date) {
            return 0;
        }

        return (int) \Illuminate\Support\Carbon::parse(Package::calendarNow()->toDateString())->diffInDays($this->expiration_date, false);
    }

    public function getFormattedIdAttribute(): string
    {
        return 'CUST-'.str_pad($this->id, 5, '0', STR_PAD_LEFT);
    }
}
