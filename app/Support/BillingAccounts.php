<?php

namespace App\Support;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;

class BillingAccounts
{
    public const ROWS = [20, 50, 100, 500, 1000, 2000];

    public static function displayStatus(Customer $customer, string $today): string
    {
        if (in_array($customer->status, ['active', 'online', 'offline'], true)
            && $customer->expiration_date && $customer->expiration_date->toDateString() < $today) {
            return 'expired';
        }

        return $customer->status;
    }

    public static function page(Request $request)
    {
        $rows = $request->integer('rows');
        return self::query($request)->latest()->orderByDesc('id')
            ->paginate(in_array($rows, self::ROWS, true) ? $rows : 20)->withQueryString();
    }

    public static function query(Request $request): Builder
    {
        $query = Customer::with(['router', 'package', 'zone', 'reseller']);
        $pending = in_array($request->status, ['pending', 'pending_activation'], true);
        $query->where('status', $pending ? '=' : '!=', 'pending_activation')
            ->withMax('payments as last_payment_date', 'payment_date');

        $today = \App\Models\Package::calendarNow()->startOfDay();
        $live = ['active', 'online', 'offline'];
        $status = $request->status ?: $request->tab;
        if ($status === 'active') {
            $query->whereIn('status', $live)->where(fn ($q) => $q
                ->whereNull('expiration_date')->orWhere('expiration_date', '>=', $today->toDateString()));
        } elseif ($status === 'expired') {
            $query->where(fn ($q) => $q->where('status', 'expired')
                ->orWhere(fn ($q) => $q->whereIn('status', $live)->where('expiration_date', '<', $today->toDateString())));
        } elseif (!$pending && ($request->status || in_array($status, ['online', 'suspended', 'left'], true))) {
            $query->where('status', $status);
        }
        if ($request->tab === 'due') {
            $query->where('previous_due', '>', 0);
        }
        if ($request->filter === 'today') {
            $zone = config('app.timezone');
            $query->where('created_at', '>=', $today->copy()->setTimezone($zone))
                ->where('created_at', '<', $today->copy()->addDay()->setTimezone($zone));
        }
        if (in_array($request->filter, ['expire-3', 'expire-7'], true) || $request->tab === 'upcoming') {
            $days = $request->filter === 'expire-3' ? 3 : 7;
            $query->whereIn('status', $live)
                ->where('expiration_date', '>=', $today->toDateString())
                ->where('expiration_date', '<', $today->copy()->addDays($days + 1)->toDateString());
        }

        // Search
        if ($term = $request->get('search')) {
            $query->where(function ($q) use ($term) {
                $q->where('full_name', 'like', "%{$term}%")
                    ->orWhere('customer_id', 'like', "%{$term}%")
                    ->orWhere('pppoe_username', 'like', "%{$term}%")
                    ->orWhere('phone_primary', 'like', "%{$term}%");
            });
        }

        // Filters
        foreach (['router_id', 'package_id', 'zone_id', 'sub_zone_id', 'connection_type', 'reseller_id'] as $filter) {
            if ($value = $request->get($filter)) {
                $query->where($filter, $value);
            }
        }

        foreach (['olt_id', 'pon_port'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }
        if ($request->filled('cycle_type')) {
            $query->whereHas('package', fn ($plan) => $plan->where('validity_unit', $request->cycle_type));
        }
        if ($request->filled('cycle_date')) {
            $query->whereDay('billing_date', $request->integer('cycle_date'));
        }
        if ($request->filled('category')) {
            $query->whereNull('reseller_id', 'and', $request->category === 'reseller');
        }
        if ($request->filled('discounted')) {
            $query->where('discount_amount', $request->boolean('discounted') ? '>' : '=', 0);
        }
        if ($request->filled('extended')) {
            $query->whereColumn('expiration_date', $request->boolean('extended') ? '>' : '<=', 'billing_date');
        }
        if ($request->filled('onu')) {
            $query->whereRaw("coalesce(onu_serial, '') ".($request->boolean('onu') ? '<>' : '=')." ''");
        }
        $operator = ['positive' => '>', 'negative' => '<', 'zero' => '='][$request->balance] ?? null;
        if ($operator) {
            $query->whereColumn('advance_balance', $operator, 'previous_due');
        }
        if ($request->filled('payment_from') || $request->filled('payment_to')) {
            $query->whereHas('payments', function ($payments) use ($request) {
                $payments->where('status', 'completed');
                if ($request->filled('payment_from')) {
                    $payments->whereDate('payment_date', '>=', $request->payment_from);
                }
                if ($request->filled('payment_to')) {
                    $payments->whereDate('payment_date', '<=', $request->payment_to);
                }
            });
        }

        foreach (['expiry' => 'expiration_date', 'join' => 'registration_date'] as $prefix => $column) {
            foreach (['from' => '>=', 'to' => '<='] as $suffix => $operator) {
                if ($date = $request->input($prefix.'_'.$suffix)) {
                    $query->whereDate($column, $operator, $date);
                }
            }
        }
        return $query;
    }
}
