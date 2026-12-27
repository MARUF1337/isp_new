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
            $info = [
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
                    $stats = $this->sessions($api, $customer, true);
                    $bytes = 0;
                    foreach ($stats as $row) {
                        $pair = preg_split('~[/,\s]+~', trim($row['bytes'] ?? ''));
                        if (!is_numeric($pair[0]) || !is_numeric($pair[1] ?? null)) {
                            return $info;
                        }
                        $bytes += (int) $pair[0] + (int) $pair[1];
                    }
                    $info['bytes'] = $stats ? $bytes : null;
                }
            } catch (MikroTikException) {
                // Basic active-session fields remain useful without secret or counter access.
            }
            return $info;
        } finally {
            $api->disconnect();
        }
    }

    public function traffic(Customer $customer): array
    {
        $api = $this->connect($customer);
        try {
            $sessions = $this->sessions($api, $customer, true);
            $download = $upload = 0;
            $ids = [];
            foreach ($sessions as $row) {
                $ids[] = $row['session-id'] ?? $row['.id'];
                if ($customer->connection_type === 'pppoe') {
                    // PPP reports router TX first, then router RX.
                    $pair = preg_split('~[/,\s]+~', trim($row['bytes'] ?? ''));
                    $down = $pair[0] ?? null;
                    $up = $pair[1] ?? null;
                } else {
                    $down = $row['bytes-out'] ?? null;
                    $up = $row['bytes-in'] ?? null;
                }
                if (!is_numeric($down) || !is_numeric($up)) {
                    throw new MikroTikException('Traffic counters unavailable.');
                }
                $download += (int) $down;
                $upload += (int) $up;
            }
            sort($ids);
            return ['online'=>(bool) $ids, 'session'=>implode('|', $ids), 'time'=>microtime(true),
                'download'=>$download, 'upload'=>$upload];
        } finally {
            $api->disconnect();
        }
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
