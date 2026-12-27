<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Services\MikroTik\ProvisioningService;
use Illuminate\Console\Command;

/**
 * Runs from cPanel cron: every minute.
 * 1) Expires customers (disable on router, disconnect session, update status).
 * 2) Retries queued provisioning operations (router offline recovery).
 */
class ProcessExpirations extends Command
{
    protected $signature = 'minju:process-expirations';

    protected $description = 'Expire customers past their expiration date and retry queued MikroTik operations (cron-driven, idempotent)';

    public function handle(ProvisioningService $mikrotik, \App\Services\Billing\BillingEngine $billing): int
    {
        $now = \App\Models\Package::calendarNow();
        $expired = Customer::expiryDue($now)->whereIn('status', ['active', 'online', 'offline']);
        $count = 0;
        foreach ($expired->lazyById(200) as $customer) {
            try {
                $expire = \Illuminate\Support\Facades\DB::transaction(function () use ($expired, $customer, $billing) {
                    $locked = (clone $expired)->whereKey($customer->id)->lockForUpdate()->first();
                    if (!$locked || $billing->renewFromWallet($locked, true)) {
                        return false;
                    }
                    return $locked->update(['status'=>'expired']);
                });
            } catch (\Throwable $error) {
                report($error);
                $this->error("Could not process {$customer->customer_id}");
                continue;
            }
            if (!$expire) {
                continue;
            }
            $count++;

            // Router ops are failure-tolerant: if offline, they will be retried next run.
            $mikrotik->disableCustomer($customer);
            $mikrotik->disconnectSession($customer);

            $this->line("Expired: {$customer->customer_id} ({$customer->full_name})");
        }

        // Retry failed provisioning for queued customers (router recovered)
        $queued = Customer::where('provisioning_status', 'queued')
            ->orWhere(function ($q) {
                $q->where('provisioning_status', 'failed')
                    ->where('updated_at', '<', now()->subMinutes(15));
            })
            ->limit(100)
            ->get();

        foreach ($queued as $customer) {
            if (in_array($customer->status, ['expired', 'disabled', 'left'])) {
                continue;
            }

            $res = $mikrotik->provisionCustomer($customer);
            if ($res['ok'] && in_array($customer->status, ['active', 'online', 'offline', 'suspended'], true)) {
                $res = $mikrotik->disconnectSession($customer);
            }
            $customer->update([
                'provisioning_status' => ($res['ok'] ?? false) ? 'provisioned' : ($res['queued'] ?? false ? 'queued' : 'failed'),
            ]);

            $this->line(($res['ok'] ?? false ? 'Provisioned: ' : 'Retry failed: ') . $customer->customer_id);
        }

        $this->info('Done. Expired: ' . $count . ', Retried: ' . $queued->count());

        return self::SUCCESS;
    }
}
