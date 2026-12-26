<?php

namespace App\Services\Billing;

use App\Models\Customer;
use App\Models\Package;
use Illuminate\Validation\ValidationException;

class FullMonth
{
    public const PORTAL_STATUSES = ['active', 'online', 'offline', 'expired', 'pending_activation'];

    public static function quote(Customer $customer): array
    {
        $today = Package::calendarNow()->toImmutable()->startOfDay();
        $previous = $customer->expiration_date?->toDateString();
        $start = $customer->status !== 'pending_activation' && $previous > $today->toDateString()
            ? $today->setDateFrom($customer->expiration_date) : $today;
        $end = $start->addMonthNoOverflow();
        $bill = (int) round(((float) $customer->monthly_bill ?: (float) $customer->package?->monthly_price) * 100);

        return [
            'package_id' => $customer->package_id,
            'status' => $customer->status === 'pending_activation' ? 'pending' : 'regular',
            'previous' => $previous,
            'next' => $end->toDateString(),
            'days' => (int) $start->diffInDays($end),
            'bill' => $bill,
            'balance' => (int) round($customer->advance_balance * 100),
        ];
    }

    // Both callers lock the customer and recheck the preview before charging.
    public static function renew(Customer $customer, BillingEngine $billing, string $source, ?string $reference = null): array
    {
        $advance = $source === 'wallet';
        $quote = self::quote($customer);
        if (!$customer->package || $quote['bill'] <= 0 || ($advance && $quote['balance'] < $quote['bill'])) {
            throw ValidationException::withMessages(['balance' => "Check the monthly bill and balance for {$customer->customer_id}."]);
        }
        return $billing->renewCustomer($customer, [
            'amount' => $quote['bill'] / 100,
            'use_advance' => $advance,
            'payment_method' => $advance ? 'other' : $source,
            'gateway_transaction_id' => $reference,
            'notes' => $advance ? 'Full Month from customer advance balance' : ($source === 'cash' ? 'Bulk Renew' : 'Online Renew'),
        ], $customer->status === 'pending_activation', $quote['next']);
    }
}
