<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Router;
use App\Services\MikroTik\ProvisioningService;
use Illuminate\Console\Command;

/**
 * Runs from cPanel cron: every 5 minutes (staggered).
 * Updates router online status, system info, and live customer online/offline state.
 */
class SyncRouterStatus extends Command
{
    protected $signature = 'minju:sync-router-status {--router=}';

    protected $description = 'Poll routers via MikroTik API, refresh online status, sessions, and customer online state';

    public function handle(ProvisioningService $mikrotik): int
    {
        $routers = Router::where('is_enabled', true)
            ->when($this->option('router'), fn ($q, $id) => $q->where('id', $id))
            ->get();

        foreach ($routers as $router) {
            try {
                $info = $mikrotik->systemInfo($router);
                $router->update([
                    'is_online' => true,
                    'last_connected_at' => now(),
                    'routeros_version' => $info['version'] ?? $router->routeros_version,
                    'board_name' => $info['board_name'] ?? $router->board_name,
                    'identity' => $info['identity'] ?? $router->identity,
                    'system_info' => $info,
                ]);

                // Session states
                $sessions = $mikrotik->activeSessions($router);
                $onlineNames = collect($sessions['pppoe'])->filter(fn ($r) => isset($r['name']))->keyBy('name');

                $customers = Customer::where('router_id', $router->id)->get();
                foreach ($customers as $customer) {
                    $isOnline = $customer->pppoe_username && $onlineNames->has($customer->pppoe_username);
                    if ($customer->connection_type === 'pppoe' && $sessions['pppoe']
                        && !\App\Services\MikroTik\RouterOsApi::isTrap($sessions['pppoe'])) {
                        \App\Models\CustomerSession::observePpp($customer, $onlineNames->get($customer->pppoe_username, []));
                    }
                    $newStatus = $isOnline && in_array($customer->status, ['active', 'online', 'offline'], true) ? 'online' : ($customer->status === 'online' ? 'active' : $customer->status);
                    Customer::whereKey($customer->id)->where('status', $customer->status)->update([
                        'status' => $newStatus,
                        'last_online_at' => $isOnline ? now() : $customer->last_online_at,
                    ]);
                }

                $this->line("Router {$router->name}: online, {$onlineNames->count()} active PPPoE sessions.");
            } catch (\Throwable $e) {
                $router->update(['is_online' => false]);
                $this->warn("Router {$router->name}: offline ({$e->getMessage()})");
            }
        }

        return self::SUCCESS;
    }
}
