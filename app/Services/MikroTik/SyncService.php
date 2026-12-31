<?php

namespace App\Services\MikroTik;

use App\Models\Customer;
use App\Models\Router;
use App\Models\RouterProfile;
use App\Models\RouterSyncLog;

/**
 * Router <-> Database synchronization.
 * NEVER deletes or overwrites unmanaged MikroTik accounts.
 * Destructive ops require explicit confirmation.
 */
class SyncService
{
    public function __construct(protected ProvisioningService $provisioning) {}

    /** Import PPPoE secrets from router into DB as preview (no writes). */
    public function previewImport(Router $router, string $type = 'pppoe'): array
    {
        $api = RouterManager::api($router);

        $path = $type === 'pppoe' ? '/ppp/secret/print' : '/ip/hotspot/user/print';
        $rows = $api->command($path) ?? [];
        $api->disconnect();

        $preview = [];
        foreach ($rows as $row) {
            if (!isset($row['name'])) {
                continue;
            }

            $comment = $row['comment'] ?? '';
            $managed = str_starts_with($comment, 'MINJU:');
            $dbCustomer = Customer::withTrashed()
                ->where('pppoe_username', $row['name'])
                ->where('router_id', $router->id)
                ->first();

            $preview[] = [
                'username' => $row['name'],
                'profile' => $row['profile'] ?? '',
                'disabled' => ($row['disabled'] ?? 'false') === 'true',
                'managed' => $managed,
                'in_db' => (bool) $dbCustomer,
                'db_customer_id' => $dbCustomer->customer_id ?? null,
                'action' => $dbCustomer ? 'link_existing' : ($managed ? 'skip' : 'suggest_create'),
            ];
        }

        return $preview;
    }

    /** Import profiles from the router into router_profiles table. */
    public function importProfiles(Router $router): array
    {
        $log = RouterSyncLog::create([
            'router_id' => $router->id,
            'sync_type' => 'profiles',
            'direction' => 'router_to_db',
            'status' => 'started',
            'initiated_by' => auth()->id(),
        ]);

        $start = microtime(true);
        $success = 0;
        $failed = 0;

        try {
            foreach (['pppoe', 'hotspot'] as $type) {
                $profiles = $this->provisioning->fetchProfiles($router, $type);
                foreach ($profiles as $profile) {
                    try {
                        RouterProfile::updateOrCreate(
                            ['router_id' => $router->id, 'name' => $profile['name'], 'type' => $type],
                            ['attributes' => $profile['raw'], 'is_managed' => false]
                        );
                        $success++;
                    } catch (\Throwable) {
                        $failed++;
                    }
                }
            }

            $log->update([
                'status' => $failed > 0 ? 'partial' : 'completed',
                'total_records' => $success + $failed,
                'success_count' => $success,
                'failed_count' => $failed,
                'duration_ms' => (int) ((microtime(true) - $start) * 1000),
            ]);

            return ['ok' => true, 'success' => $success, 'failed' => $failed];
        } catch (MikroTikException $e) {
            $log->update(['status' => 'failed', 'details' => ['error' => $e->getMessage()]]);
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /** DB -> Router: restore managed accounts (only MINJU-tagged or new). */
    public function pushManagedAccounts(Router $router, bool $confirmed = false): array
    {
        if (!$confirmed) {
            return ['ok' => false, 'confirm_required' => true, 'message' => 'This operation creates/enables accounts on the router. Confirm to proceed.'];
        }

        $log = RouterSyncLog::create([
            'router_id' => $router->id,
            'sync_type' => 'export',
            'direction' => 'db_to_router',
            'status' => 'started',
            'initiated_by' => auth()->id(),
        ]);

        $customers = Customer::where('router_id', $router->id)
            ->whereIn('status', ['active', 'online', 'offline'])
            ->get();

        $success = 0;
        $failed = 0;
        $details = [];

        foreach ($customers as $customer) {
            $res = $this->provisioning->provisionCustomer($customer);
            if ($res['ok'] ?? false) {
                $success++;
                $customer->update(['provisioning_status' => 'provisioned']);
            } else {
                $failed++;
                $details[] = ['customer' => $customer->customer_id, 'error' => $res['message'] ?? 'unknown'];
            }
        }

        $log->update([
            'status' => $failed > 0 ? 'partial' : 'completed',
            'total_records' => $customers->count(),
            'success_count' => $success,
            'failed_count' => $failed,
            'details' => $details,
            'duration_ms' => (int) ((microtime(true) - $log->created_at->timestamp) * 1000),
        ]);

        return ['ok' => true, 'success' => $success, 'failed' => $failed, 'log_id' => $log->id];
    }

    /** Detect mismatches: missing users / wrong profile / status drift. */
    public function detectMismatches(Router $router): array
    {
        $api = RouterManager::api($router);
        $secrets = $api->command('/ppp/secret/print') ?? [];
        $active = $api->command('/ppp/active/print') ?? [];
        $api->disconnect();

        $routerUsers = collect($secrets)->filter(fn ($r) => isset($r['name']))->keyBy('name');
        $activeUsers = collect($active)->filter(fn ($r) => isset($r['name']))->pluck('name')->flip();

        $dbCustomers = Customer::where('router_id', $router->id)
            ->whereNotIn('status', ['left', 'disabled'])
            ->get();

        $missing = [];
        $profileMismatch = [];
        $statusMismatch = [];
        $unmanaged = [];

        foreach ($dbCustomers as $customer) {
            $username = $customer->pppoe_username;
            if (!$routerUsers->has($username)) {
                $missing[] = [
                    'customer_id' => $customer->customer_id,
                    'username' => $username,
                    'db_status' => $customer->status,
                ];
                continue;
            }

            $secret = $routerUsers->get($username);
            $paidProfile = $customer->package->routerProfile->name ?? '';
            $expectedProfile = match (true) {
                in_array($customer->status, ['pending_activation', 'suspended'], true) =>
                    RouterProfile::expiredFor($customer)?->name ?? '',
                $customer->status === 'expired' =>
                    RouterProfile::expiredFor($customer)?->name ?? $paidProfile,
                default => $paidProfile,
            };
            if (($secret['profile'] ?? '') !== $expectedProfile) {
                $profileMismatch[] = [
                    'customer_id' => $customer->customer_id,
                    'username' => $username,
                    'router_profile' => $secret['profile'] ?? '',
                    'expected_profile' => $expectedProfile,
                ];
            }

            $isOnline = $activeUsers->has($username);
            $expectedDisabled = $customer->status === 'expired';
            if ($isOnline && $expectedDisabled) {
                $statusMismatch[] = [
                    'customer_id' => $customer->customer_id,
                    'username' => $username,
                    'issue' => 'active_on_router_but_should_be_blocked',
                ];
            }
        }

        foreach ($routerUsers as $username => $secret) {
            $comment = $secret['comment'] ?? '';
            $inDb = $dbCustomers->firstWhere('pppoe_username', $username);
            if (!$inDb && !str_starts_with($comment, 'MINJU:')) {
                $unmanaged[] = [
                    'username' => $username,
                    'profile' => $secret['profile'] ?? '',
                    'note' => 'Unmanaged account — MINJU will never modify this.',
                ];
            }
        }

        return [
            'missing_on_router' => $missing,
            'profile_mismatch' => $profileMismatch,
            'status_mismatch' => $statusMismatch,
            'unmanaged_router_accounts' => $unmanaged,
        ];
    }
}
