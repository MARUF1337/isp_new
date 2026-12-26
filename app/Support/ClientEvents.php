<?php

namespace App\Support;

use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ClientEvents
{
    private function historyAvailable(): bool
    {
        if (Schema::hasTable('client_events')) {
            return true;
        }

        logger()->warning('Customer history skipped because client_events is missing. Run php artisan migrate.');

        return false;
    }

    public static function record(Customer $client, string $policy, string $message, string $kind = 'task', ?string $mac = null): int
    {
        return DB::table('client_events')->insertGetId([
            'customer_id' => $client->id, 'kind' => $kind, 'policy' => $policy,
            'actor' => auth()->user()?->name, 'ip' => auth()->check() ? request()->ip() : null,
            'message' => $message, 'mac' => $mac, 'created_at' => now(),
        ]);
    }

    public function created(Customer $client): void
    {
        if (!$this->historyAvailable()) {
            return;
        }

        self::record($client, 'create', "Created {$client->customer_id} / {$client->pppoe_username}", 'task', $client->mac_address);
    }

    public function updated(Customer $client): void
    {
        if (!$this->historyAvailable()) {
            return;
        }

        $previousMac = $client->getRawOriginal('mac_address');
        if ($previousMac && $client->wasChanged('mac_address') && !DB::table('client_events')
            ->where('customer_id', $client->id)->where('mac', $previousMac)->exists()) {
            self::record($client, 'previous', 'Previously saved MAC', 'mac', $previousMac);
        }
        $changes = [];
        foreach (array_keys($client->getChanges()) as $field) {
            if (in_array($field, ['updated_at', 'last_online_at', 'provisioning_status'])) {
                continue;
            }
            $label = ucfirst(str_replace('_', ' ', $field));
            $changes[] = in_array($field, ['pppoe_username','status','package_id','expiration_date','mac_address','monthly_bill','zone_id'])
                ? "$label changed from ".$client->getRawOriginal($field).' to '.$client->getAttributes()[$field]
                : "$label updated";
        }
        if ($changes) {
            $policy = $client->wasChanged('expiration_date') && request()->routeIs(
                'admin.customers.*renew*', 'admin.customers.store', 'admin.customers.recharge'
            ) ? 'renew' : 'update';
            self::record($client, $policy, implode('. ', $changes), 'task', $client->wasChanged('mac_address') ? $client->mac_address : null);
        }
    }
}
