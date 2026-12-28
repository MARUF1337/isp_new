<?php

namespace App\Services\MikroTik;

use App\Models\Customer;

class ClientConnection
{
    protected function connect(Customer $customer): RouterOsApi
    {
        if (!$customer->router || !$customer->pppoe_username) {
            throw new MikroTikException('Missing router or username.');
        }
        try {
            return RouterManager::api($customer->router);
        } catch (MikroTikException) {
            throw new MikroTikException('Router unavailable. Check the connection and retry.');
        }
    }

    private function rows(RouterOsApi $api, string $path, array $fields = [], array $filters = []): array
    {
        $rows = $api->command($path, $fields, $filters);
        if (!$rows || RouterOsApi::isTrap($rows)) {
            throw new MikroTikException('MikroTik did not confirm the request.');
        }
        return array_filter($rows, fn ($row) => isset($row['.id']));
    }

    private function sessions(RouterOsApi $api, Customer $customer, bool $stats): array
    {
        $ppp = $customer->connection_type === 'pppoe';
        $key = $ppp ? 'name' : 'user';
        $rows = $this->rows($api, $ppp ? '/ppp/active/print' : '/ip/hotspot/active/print',
            $ppp && $stats ? ['=stats='] : [], ['?'.$key.'='.$customer->pppoe_username]);
        return array_values(array_filter($rows, fn ($row) => ($row[$key] ?? null) === $customer->pppoe_username));
    }

    public function updateCredentials(Customer $customer, bool $updatePassword): void
    {
        $api = $this->connect($customer);
        try {
            // The panel name may already differ after an older panel-only edit.
            $tag = $customer->routerComment();
            $rows = $this->rows($api, '/ppp/secret/print', ['=.proplist=.id,name,comment'], ['?comment='.$tag]);
            if (!$rows) {
                $tag = 'MINJU:'.$customer->customer_id;
                $rows = $this->rows($api, '/ppp/secret/print', ['=.proplist=.id,name,comment'], ['?comment='.$tag]);
            }
            $secret = reset($rows);
            if (!$customer->customer_id || count($rows) !== 1 || ($secret['comment'] ?? null) !== $tag) {
                throw new MikroTikException('No unique managed PPPoE secret found. Check the MikroTik account.');
            }

            $fields = ['=.id='.$secret['.id']];
            if (($secret['name'] ?? null) !== $customer->pppoe_username) {
                $taken = $this->rows($api, '/ppp/secret/print', ['=.proplist=.id'], ['?name='.$customer->pppoe_username]);
                if ($taken) {
                    throw new MikroTikException('This PPPoE username is already in use on the router.');
                }
                $fields[] = '=name='.$customer->pppoe_username;
            }
            if ($updatePassword && filled($customer->pppoe_password)) {
                $fields[] = '=password='.$customer->pppoe_password;
            }
            if (count($fields) > 1) {
                $this->rows($api, '/ppp/secret/set', $fields);
            }
        } finally {
            $api->disconnect();
        }
    }

    public function disconnect(Customer $customer): int
    {
        $api = $this->connect($customer);
        try {
            $sessions = $this->sessions($api, $customer, false);
            $path = $customer->connection_type === 'pppoe' ? '/ppp/active/remove' : '/ip/hotspot/active/remove';
            foreach ($sessions as $session) {
                $this->rows($api, $path, ['=.id='.$session['.id']]);
            }
            return count($sessions);
        } finally {
            $api->disconnect();
        }
    }

    public function liveInfo(Customer $customer): array
    {
        $api = $this->connect($customer);
        try {
            $sessions = $this->sessions($api, $customer, false);
            $current = $sessions[0] ?? [];
            \App\Models\CustomerSession::observePpp($customer, $current);
            $info = [
                'vendor' => \App\Models\CustomerSession::vendor($current['caller-id'] ?? null),
                'online' => (bool) $sessions,
                'mac' => $current['caller-id'] ?? null,
                'ip' => $current['address'] ?? null,
                'uptime' => $current['uptime'] ?? null,
                'bytes' => null,
            ];
            try {
                $secret = $this->secret($api, $customer);
                $info['savedMac'] = $secret['caller-id'] ?? '';
                $info['lastLogout'] = $secret['last-logged-out'] ?? null;
            } catch (MikroTikException) {
                // Reading active sessions does not require access to the secret.
            }
            try {
                if ($sessions) {
                    $traffic = $this->readTraffic($api, $customer);
                    if ($traffic['online']) {
                        $info['bytes'] = isset($traffic['download'], $traffic['upload']) ? $traffic['download'] + $traffic['upload'] : null;
                        $info['download'] = $traffic['download'] ?? null;
                        $info['upload'] = $traffic['upload'] ?? null;
                    }
                }
            } catch (MikroTikException) {
                // Basic active-session fields remain useful without secret or counter access.
            }
            if ($info['bytes'] === null) {
                $session = $customer->sessions()->where('router_id', $customer->router_id)->latest('id')->first();
                if ($session) {
                    $info['bytes'] = (int) $session->bytes_in + (int) $session->bytes_out;
                }
            }
            return $info;
        } finally {
            $api->disconnect();
        }
    }

    public function ping(Customer $customer): array
    {
        $api = $this->connect($customer);
        try {
            $address = $this->sessions($api, $customer, false)[0]['address'] ?? $customer->static_ip;
            if (!filter_var($address, FILTER_VALIDATE_IP)) {
                throw new MikroTikException('No assigned IP address.');
            }
            $rows = $api->command('/ping', ['=address='.$address, '=count=5']);
            if (!$rows || RouterOsApi::isTrap($rows)) {
                throw new MikroTikException('Router could not run ping.');
            }
            $packets = [];
            foreach ($rows as $row) {
                if (($row['!type'] ?? '') === '!done' || !isset($row['time']) && !isset($row['status']) && !isset($row['seq'])) {
                    continue;
                }
                $packets[] = array_intersect_key($row, array_flip(['size','time','ttl','status']));
            }
            return ['ip'=>$address, 'packets'=>$packets];
        } finally {
            $api->disconnect();
        }
    }

    public function traffic(Customer $customer): array
    {
        $api = $this->connect($customer);
        try {
            return $this->readTraffic($api, $customer);
        } finally {
            $api->disconnect();
        }
    }

    private function readTraffic(RouterOsApi $api, Customer $customer): array
    {
        $ppp = $customer->connection_type === 'pppoe';
        // The dynamic PPPoE interface exposes the same byte counters shown in
        // WinBox. Prefer these cumulative counters for both the details page
        // and the live graph; active-session stats are not available on every
        // RouterOS version.
        if ($ppp) {
            try {
                $interface = $this->interfaceTraffic($api, $customer, '');
                if (isset($interface['download'], $interface['upload']) || !$interface['online']) {
                    return $interface;
                }
            } catch (MikroTikException $e) {
                // The PPPoE interface list is unavailable on this router/version;
                // fall through to the active-session counters below.
            }
        }
        $statsError = null;
        try {
            $sessions = $this->sessions($api, $customer, true);
        } catch (MikroTikException $error) {
            $statsError = $error;
            $sessions = $this->sessions($api, $customer, false);
        }
        // Some RouterOS versions return an empty active list for `=stats=` even
        // while the user is connected. Recheck without stats before reporting offline.
        if (!$sessions && $ppp && !$statsError) {
            $sessions = $this->sessions($api, $customer, false);
        }
        if (!$sessions && $ppp) {
            return $this->interfaceTraffic($api, $customer, '');
        }
        $download = $upload = 0;
        $ids = [];
        foreach ($sessions as $row) {
            $ids[] = $row['session-id'] ?? $row['.id'];
            $pair = preg_split('~[/,\s]+~', trim($row['bytes'] ?? ''));
            $down = $row['bytes-out'] ?? ($ppp ? $pair[0] : null);
            $up = $row['bytes-in'] ?? ($ppp ? ($pair[1] ?? null) : null);
            if (!is_numeric($down) || !is_numeric($up)) {
                if ($ppp && count($sessions) === 1) {
                    return $this->interfaceTraffic($api, $customer, $ids[0]);
                }
                throw new MikroTikException('Traffic counters unavailable.');
            }
            $download += (int) $down;
            $upload += (int) $up;
        }
        sort($ids);
        return ['online'=>(bool) $ids, 'session'=>implode('|', $ids), 'time'=>microtime(true),
            'download'=>$download, 'upload'=>$upload];
    }

    private function interfaceTraffic(RouterOsApi $api, Customer $customer, string $session): array
    {
        // Match the live PPPoE binding, including custom interface names.
        $bindings = $api->command('/interface/pppoe-server/print',
            ['=.proplist=.id,name,user'], ['?user='.$customer->pppoe_username]);
        if (!$bindings || RouterOsApi::isTrap($bindings)) {
            throw new MikroTikException('PPPoE interface list unavailable.');
        }
        $bindings = array_values(array_filter($bindings, fn ($row) => ($row['user'] ?? null) === $customer->pppoe_username && !empty($row['name'])));
        $binding = $bindings[0] ?? null;
        if (!$binding) {
            return ['online'=>false, 'session'=>'', 'time'=>microtime(true), 'download'=>0, 'upload'=>0];
        }
        $identity = 'interface:'.$session.':'.$binding['.id'];
        $rows = $api->command('/interface/print', ['=stats=', '=.proplist=.id,name,tx-byte,rx-byte'], ['?name='.$binding['name']]);
        $row = collect($rows)->firstWhere('name', $binding['name']);
        if (is_numeric($row['tx-byte'] ?? null) && is_numeric($row['rx-byte'] ?? null)) {
            return ['online'=>true, 'session'=>$identity, 'time'=>microtime(true),
                // RouterOS Tx is sent from the router to the client (download);
                // Rx is received by the router from the client (upload).
                'download'=>(int) $row['tx-byte'], 'upload'=>(int) $row['rx-byte']];
        }

        // Some RouterOS versions expose only live rates for dynamic PPP interfaces.
        $rates = $api->command('/interface/monitor-traffic', ['=interface='.$binding['name'], '=once=']);
        $rate = collect($rates)->firstWhere('name', $binding['name']);
        if (!is_numeric($rate['tx-bits-per-second'] ?? null) || !is_numeric($rate['rx-bits-per-second'] ?? null)) {
            throw new MikroTikException('Interface counters unavailable.');
        }
        return ['online'=>true, 'session'=>$identity, 'time'=>microtime(true),
            'downBps'=>(int) $rate['tx-bits-per-second'], 'upBps'=>(int) $rate['rx-bits-per-second']];
    }

    private function secret(RouterOsApi $api, Customer $customer): array
    {
        $rows = $this->rows($api, '/ppp/secret/print', ['=.proplist=.id,name,comment,caller-id,last-logged-out'],
            ['?name='.$customer->pppoe_username]);
        $row = reset($rows);
        if (count($rows) !== 1 || ($row['name'] ?? null) !== $customer->pppoe_username
            || !$customer->ownsRouterComment($row['comment'] ?? null)) {
            throw new MikroTikException('No matching managed PPPoE account.');
        }
        return $row;
    }

    public function mac(Customer $customer, string $action): string
    {
        $api = $this->connect($customer);
        try {
            $secret = $this->secret($api, $customer);
            $current = strtoupper($secret['caller-id'] ?? '');
            if ($action === 'status' || ($action === 'bind') === ($current !== '')) {
                return $current;
            }
            $target = '';
            if ($action === 'bind') {
                $sessions = $this->sessions($api, $customer, false);
                $target = strtoupper($sessions[0]['caller-id'] ?? '');
                if (count($sessions) !== 1 || !filter_var($target, FILTER_VALIDATE_MAC)
                    || $target === '00:00:00:00:00:00') {
                    throw new MikroTikException('Bind requires one active PPPoE session with a valid MAC.');
                }
            }
            $this->rows($api, '/ppp/secret/set', ['=.id='.$secret['.id'], '=caller-id='.$target]);
            $actual = strtoupper($this->secret($api, $customer)['caller-id'] ?? '');
            if ($actual !== $target) {
                throw new MikroTikException('MAC change could not be verified.');
            }
            return $actual;
        } finally {
            $api->disconnect();
        }
    }
}
