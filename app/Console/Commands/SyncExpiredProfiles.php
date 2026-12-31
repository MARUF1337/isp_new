<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Services\MikroTik\ProvisioningService;
use Illuminate\Console\Command;

/**
 * One-shot / on-demand backfill: accounts that expired before the
 * expired-profile shift existed are still on their paid MikroTik profile.
 * Idempotent — accounts already disabled and on the expired profile are left alone.
 * Connection failures stay queued and are retried by minju:process-expirations.
 */
class SyncExpiredProfiles extends Command
{
    protected $signature = 'minju:sync-expired-profiles {--limit= : Process at most N accounts}';

    protected $description = 'Move expired customers to the configured MikroTik expired profile and ensure they are disabled';

    public function handle(ProvisioningService $mikrotik): int
    {
        $query = Customer::where('status', 'expired')->orderBy('id');
        $limit = (int) $this->option('limit');
        $customers = $limit > 0 ? $query->take($limit)->get() : $query->lazyById(100);

        $applied = $failed = 0;
        foreach ($customers as $customer) {
            $res = $mikrotik->disableCustomer($customer);
            $customer->update([
                'provisioning_status' => ($res['ok'] ?? false)
                    ? 'provisioned'
                    : (($res['queued'] ?? false) ? 'queued' : 'failed'),
            ]);

            if ($res['ok'] ?? false) {
                $applied++;
                $this->line("Applied: {$customer->customer_id} ({$customer->full_name})");
            } else {
                $failed++;
                $this->error("Failed: {$customer->customer_id} — " . ($res['message'] ?? 'unknown'));
            }
        }

        $this->info("Done. Applied: {$applied}, Failed: {$failed}.");

        return self::SUCCESS;
    }
}
