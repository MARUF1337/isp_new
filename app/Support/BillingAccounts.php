<?php

namespace App\Support;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;

class BillingAccounts
{
    public static function query(Request $request): Builder
    {
        $query = Customer::with(['router', 'package', 'zone', 'reseller']);
        $pending = in_array($request->status, ['pending', 'pending_activation'], true);
        $query->where('status', $pending ? '=' : '!=', 'pending_activation')
            ->withMax('payments as last_payment_date', 'payment_date');

        // Tab filters
        if ($tab = $request->get('tab')) {
            match ($tab) {
                'active' => $query->where('status', 'active'),
                'online' => $query->where('status', 'online'),
                'expired' => $query->where('status', 'expired'),
                'suspended' => $query->where('status', 'suspended'),
                'left' => $query->where('status', 'left'),
                'due' => $query->where('previous_due', '>', 0),
                'upcoming' => $query->whereBetween('expiration_date', [today(), today()->addDays(7)]),
                default => null,
            };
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
        foreach (['router_id', 'package_id', 'zone_id', 'sub_zone_id', 'connection_type', 'reseller_id', 'status'] as $filter) {
            if ($value = $request->get($filter)) {
                if ($filter !== 'status' || ! $pending) {
                    $query->where($filter, $value);
                }
            }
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
