<?php

namespace App\Services\Billing;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Transaction;
use App\Services\MikroTik\ProvisioningService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BillingEngine
{
    public function __construct(
        protected ProvisioningService $mikrotik
    ) {}

    public function adjustWallet(Customer $customer, array $data): void
    {
        DB::transaction(function () use ($customer, $data) {
            $account = Customer::lockForUpdate()->findOrFail($customer->id);
            if (($data['action'] ?? 'credit') === 'credit') {
                $this->renewCustomer($account, $data + ['payment_type'=>'advance']);
                if (!empty($data['renew_now'])) {
                    $account->refresh();
                    if (!in_array($account->status, ['active','online','offline','expired'], true)
                        || !$this->renewFromWallet($account)) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['amount'=>'Cannot renew. Check account status and package balance.']);
                    }
                }
                return;
            }

            $after = round($account->advance_balance - $data['amount'], 2);
            if ($after < 0) {
                throw \Illuminate\Validation\ValidationException::withMessages(['amount'=>'Insufficient balance.']);
            }
            $account->transactions()->create([
                'transaction_number'=>$this->nextNumber('TXN', Transaction::class),
                'type'=>'debit', 'category'=>'recharge', 'amount'=>$data['amount'],
                'balance_before'=>$account->advance_balance, 'balance_after'=>$after,
                'description'=>'Wallet debit via '.$data['payment_method'], 'notes'=>$data['notes'],
                'created_by'=>auth()->id(),
            ]);
            $account->update(['advance_balance'=>$after]);
        });
    }

    // The caller holds the customer row lock until both ledger and expiry are committed.
    public function renewFromWallet(Customer $account, bool $automatic = false): bool
    {
        $price = (float) $account->package?->monthly_price;
        if ($price <= 0 || $account->advance_balance < $price) {
            return false;
        }
        $this->renewCustomer($account, [
            'amount'=>$price, 'use_advance'=>true, 'payment_method'=>'other',
            'notes'=>'Package renewal from advance balance', 'automatic'=>$automatic,
        ]);
        return true;
    }

    /**
     * Renew a customer: record payment, extend expiry, re-enable on router.
     * Extend basis: from current expiry (if still valid) or from payment date (if expired).
     */
    public function renewCustomer(Customer $customer, array $data, bool $initialMonth = false, ?string $targetExpiry = null): array
    {
        return DB::transaction(function () use ($customer, $data, $initialMonth, $targetExpiry) {
            $package = $customer->package;

            $recharge = ($data['payment_type'] ?? null) === 'advance';
            if ($recharge) {
                $customer = Customer::lockForUpdate()->findOrFail($customer->id);
                $package = $customer->package;
            }
            $amount = (float) ($data['amount'] ?? $package->monthly_price);
            $discount = (float) ($data['discount'] ?? 0);
            $payable = max(0, $amount - $discount);

            // Payment record
            $payment = Payment::create([
                'payment_number' => $this->nextNumber('PAY', Payment::class),
                'customer_id' => $customer->id,
                'payment_type' => $data['payment_type'] ?? 'renewal',
                'payment_method' => $data['payment_method'] ?? 'cash',
                'amount' => $payable,
                'gateway_charge' => 0,
                'net_amount' => $payable,
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'gateway_transaction_id' => $data['gateway_transaction_id'] ?? null,
                'collected_by' => $data['collected_by'] ?? auth()->id(),
                'reseller_id' => $customer->reseller_id,
                'reseller_commission' => $recharge ? 0 : $this->resellerCommission($customer, $payable),
                'status' => 'completed',
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
            ]);

            // Extend expiry: from current expiry if in future, else from today
            $today = $package->calendarNow();
            $basis = $customer->expiration_date && $customer->expiration_date->toDateString() > $today->toDateString()
                ? $customer->expiration_date
                : $today;
            $disconnect = $initialMonth && $customer->status === 'pending_activation'
                && $customer->provisioning_status !== 'pending';
            $useAdvance = $data['use_advance'] ?? false;
            if ($recharge) {
                $before = (float) $customer->advance_balance;
                $after = round($before + $payable, 2);
                $customer->update(['advance_balance' => $after]);
                $newExpiry = $customer->expiration_date?->toDateString();
            } else {
                $newExpiry = $targetExpiry ?? ($initialMonth ? $today->copy()->addMonthNoOverflow()->toDateString() : $package->expiryFrom($basis)->toDateString());
                $before = (float) ($useAdvance ? $customer->advance_balance : $customer->previous_due);
                $after = round($before - $payable, 2);
                if ($useAdvance && $after < 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['balance' => 'Insufficient advance balance.']);
                }
                $customer->update([
                    ...($useAdvance ? ['advance_balance' => $after] : []),
                    'expiration_date' => $newExpiry,
                    'expiration_time' => ($data['automatic'] ?? false) && $customer->expiration_time
                        ? $customer->expiration_time : $today->format('H:i:00'),
                    'status' => 'active',
                ]);
            }

            $invoice = Invoice::create([
                'invoice_number' => $this->nextNumber('INV', Invoice::class),
                'customer_id' => $customer->id,
                'package_id' => $package->id,
                'billing_period_start' => ($recharge || $initialMonth ? $today : $basis)->toDateString(),
                'billing_period_end' => $recharge ? $today->toDateString() : $newExpiry,
                'service_expires_at' => $newExpiry ? $newExpiry.' '.($customer->expiration_time ?: '00:00:00') : null,
                'monthly_price' => $amount,
                'discount_amount' => min($amount, $discount),
                'total_amount' => $payable,
                'paid_amount' => $payable,
                'due_amount' => 0,
                'status' => 'paid',
                'billing_type' => $customer->billing_type ?? 'prepaid',
                'created_by' => $payment->collected_by,
                'notes' => $recharge ? 'Advance recharge' : 'Renew Bill',
            ]);
            $payment->update(['invoice_id' => $invoice->id]);
            // Transaction ledger
            Transaction::create([
                'transaction_number' => $this->nextNumber('TXN', Transaction::class),
                'customer_id' => $customer->id,
                'payment_id' => $payment->id,
                'type' => $useAdvance ? 'debit' : 'credit',
                'invoice_id' => $invoice->id,
                'category' => $recharge ? 'recharge' : 'renewal',
                'amount' => $payable,
                'balance_before' => $before,
                'balance_after' => max(0, $after),
                'notes' => $data['notes'] ?? null,
                'description' => $recharge ? 'Advance recharge' : "Renewal {$package->name} — valid till {$newExpiry}",
                'created_by' => auth()->id(),
            ]);

            if ($recharge || ($data['automatic'] ?? false)) {
                return ['ok'=>true, 'payment'=>$payment, 'new_expiry'=>$newExpiry];
            }

            // Re-enable on router (queued if offline)
            if ($initialMonth) {
                DB::afterCommit(function () use ($customer, $disconnect) {
                    try {
                        $result = $this->mikrotik->provisionCustomer($customer->fresh());
                        if ($result['ok'] && $disconnect) {
                            $result = $this->mikrotik->disconnectSession($customer);
                        }
                        $customer->update(['provisioning_status' => $result['ok'] ? 'provisioned' : 'failed']);
                    } catch (\Throwable $error) {
                        report($error);
                        $customer->update(['provisioning_status' => 'failed']);
                    }
                });
                $provision = ['queued' => true];
            } else {
                $provision = $this->mikrotik->enableCustomer($customer->fresh());
            }

            // If expired date passed, activation date may be null
            if (! $customer->activation_date) {
                $customer->update(['activation_date' => now()->toDateString()]);
            }

            return [
                'ok' => true,
                'payment' => $payment,
                'new_expiry' => $newExpiry,
                'provisioning' => $provision,
            ];
        });
    }

    /** Partial/full payment against an invoice. */
    public function payInvoice(Invoice $invoice, array $data): array
    {
        return DB::transaction(function () use ($invoice, $data) {
            $amount = (float) $data['amount'];

            if ($amount <= 0) {
                return ['ok' => false, 'message' => 'Invalid amount.'];
            }

            if ($amount > (float) $invoice->due_amount + 0.001) {
                return ['ok' => false, 'message' => 'Amount exceeds invoice due. Use advance/recharge for excess.'];
            }

            $payment = Payment::create([
                'payment_number' => $this->nextNumber('PAY', Payment::class),
                'customer_id' => $invoice->customer_id,
                'invoice_id' => $invoice->id,
                'payment_type' => $data['payment_type'] ?? ($amount >= (float) $invoice->due_amount ? 'full' : 'partial'),
                'payment_method' => $data['payment_method'] ?? 'cash',
                'amount' => $amount,
                'gateway_charge' => 0,
                'net_amount' => $amount,
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'collected_by' => $data['collected_by'] ?? auth()->id(),
                'status' => 'completed',
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
            ]);

            $paid = (float) $invoice->paid_amount + $amount;
            $due = max(0, (float) $invoice->total_amount - $paid);

            $status = $due <= 0.001 ? 'paid' : ($paid > 0 ? 'partially_paid' : $invoice->status);
            $invoice->update(['paid_amount' => $paid, 'due_amount' => $due, 'status' => $status]);

            return ['ok' => true, 'payment' => $payment, 'invoice' => $invoice->fresh()];
        });
    }

    /** Generate invoice (manual). Auto generation happens via scheduler. */
    public function generateInvoice(Customer $customer, ?string $periodStart = null, ?string $periodEnd = null): Invoice
    {
        return DB::transaction(function () use ($customer, $periodStart, $periodEnd) {
            $package = $customer->package;

            $start = $periodStart ? Carbon::parse($periodStart) : now()->startOfMonth();
            $end = $periodEnd ? Carbon::parse($periodEnd) : now()->endOfMonth();

            $base = (float) $package->monthly_price;
            $discount = round($base * ((float) $package->discount_percentage / 100), 2)
                + (float) $customer->discount_amount;
            $vat = round(($base - $discount) * ((float) $package->vat_percentage / 100), 2);
            $installment = (float) $customer->installation_charge;

            $total = $base - $discount + $vat + $installment + (float) $customer->previous_due;

            return Invoice::create([
                'invoice_number' => $this->nextNumber('INV', Invoice::class),
                'customer_id' => $customer->id,
                'package_id' => $package->id,
                'billing_period_start' => $start->toDateString(),
                'billing_period_end' => $end->toDateString(),
                'monthly_price' => $base,
                'discount_amount' => $discount,
                'vat_amount' => $vat,
                'installation_charge' => $installment,
                'previous_due' => (float) $customer->previous_due,
                'total_amount' => $total,
                'paid_amount' => 0,
                'due_amount' => $total,
                'status' => 'unpaid',
                'billing_type' => $customer->billing_type ?? Setting::get('billing.type', 'prepaid'),
                'due_date' => $customer->expiration_date ?? $end->toDateString(),
                'created_by' => auth()->id(),
            ]);
        });
    }

    /** Add manual adjustment/debit (previous due etc.) without deleting records. */
    public function adjustBalance(Customer $customer, float $amount, string $reason, string $type = 'debit'): Transaction
    {
        return DB::transaction(function () use ($customer, $amount, $reason, $type) {
            $before = (float) $customer->previous_due;
            $after = $type === 'debit' ? $before + $amount : max(0, $before - $amount);

            $customer->update(['previous_due' => $after]);

            return Transaction::create([
                'transaction_number' => $this->nextNumber('TXN', Transaction::class),
                'customer_id' => $customer->id,
                'type' => $type,
                'category' => 'adjustment',
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'description' => $reason,
                'created_by' => auth()->id(),
            ]);
        });
    }

    protected function resellerCommission(Customer $customer, float $amount): float
    {
        if (! $customer->reseller_id) {
            return 0;
        }

        $rate = (float) $customer->reseller->commission_percentage;

        return round($amount * $rate / 100, 2);
    }

    protected function nextNumber(string $prefix, string $model): string
    {
        $year = now()->format('Y');
        $count = $model::withTrashed()->whereYear('created_at', $year)->count() + 1;

        return sprintf('%s-%s-%05d', $prefix, $year, $count);
    }
}
