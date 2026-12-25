<?php

namespace App\Services\MikroTik;

use App\Models\Customer;
use App\Models\Router;
use App\Models\RouterProfile;

/**
 * Provisioning service. STRICT RULES:
 * - Uses MikroTik profiles; a missing plan profile is created once, on demand.
 * - Auth happens directly on MikroTik (no RADIUS anywhere).
 * - Never touches unmanaged users.
 * - Idempotent: duplicate-safe creates/enable/disable.
 */
class ProvisioningService
{
    /** Create (or verify existing) PPP secret / hotspot user for a customer. */
    public function provisionCustomer(Customer $customer): array
    {
        $router = $customer->router;

        // Validate profile exists on the router
        $profileName = $customer->package->routerProfile->name ?? null;
        if (!$profileName) {
            return ['ok' => false, 'message' => 'Package has no mapped MikroTik profile.'];
        }

        try {
            $api = RouterManager::api($router);
        } catch (MikroTikException $e) {
            return ['ok' => false, 'queued' => true, 'message' => $e->getMessage()];
        }

        // The plan's profile may not exist on the router yet — create it now so
        // the account is created with a working profile and can connect.
        try {
            $this->ensureProfileOn($api, $customer->connection_type, $profileName, $this->rateLimitFor($customer->package));
        } catch (MikroTikException $e) {
            $api->disconnect();

            return ['ok' => false, 'queued' => true, 'message' => $e->getMessage()];
        }

        $username = $customer->pppoe_username;
        $password = $customer->pppoe_password ?? '';

        if ($customer->connection_type === 'pppoe') {
            $existing = $api->command('/ppp/secret/print', [], ['?name=' . $username]);
            $rows = $existing ?? [];

            if ($rows !== [] && isset($rows[0]['!type']) && $rows[0]['!type'] !== '!trap') {
                $secret = $rows[0];
                if (($secret['profile'] ?? '') !== $profileName || ($secret['disabled'] ?? 'false') === 'true') {
                    // managed secret exists -> update profile & enable
                    $api->command('/ppp/secret/set', [
                        '=.id=' . $secret['.id'],
                        '=profile=' . $profileName,
                        '=password=' . $password,
                        '=disabled=no',
                    ]);
                }
                $api->disconnect();
                return ['ok' => true, 'message' => 'Existing managed PPP secret verified and enabled.'];
            }

            if (isset($rows[0]['!type']) && $rows[0]['!type'] === '!trap') {
                $api->disconnect();
                return ['ok' => false, 'message' => $rows[0]['message'] ?? 'MikroTik error while checking secret.'];
            }

            // Create new secret with EXISTING profile
            $created = $api->command('/ppp/secret/add', [
                '=name=' . $username,
                '=password=' . $password,
                '=profile=' . $profileName,
                '=comment=MINJU:' . $customer->customer_id,
            ]);

            $ok = $created !== null && ! RouterOsApi::isTrap($created);
            $api->disconnect();

            return $ok
                ? ['ok' => true, 'message' => 'PPP secret created with existing profile.']
                : ['ok' => false, 'message' => RouterOsApi::trapMessage($created) ?: 'Failed to create PPP secret.'];
        }

        // Hotspot user
        $existing = $api->command('/ip/hotspot/user/print', [], ['?name=' . $username]);
        $rows = $existing ?? [];

        if ($rows !== [] && isset($rows[0]['!type']) && $rows[0]['!type'] !== '!trap') {
            $user = $rows[0];
            if (($user['profile'] ?? '') !== $profileName || ($user['disabled'] ?? 'false') === 'true') {
                $api->command('/ip/hotspot/user/set', [
                    '=.id=' . $user['.id'],
                    '=profile=' . $profileName,
                    '=password=' . $password,
                    '=disabled=no',
                ]);
            }
            $api->disconnect();
            return ['ok' => true, 'message' => 'Existing managed hotspot user verified and enabled.'];
        }

        $created = $api->command('/ip/hotspot/user/add', [
            '=name=' . $username,
            '=password=' . $password,
            '=profile=' . $profileName,
            '=comment=MINJU:' . $customer->customer_id,
        ]);

        $ok = $created !== null && ! RouterOsApi::isTrap($created);
        $api->disconnect();

        return $ok
            ? ['ok' => true, 'message' => 'Hotspot user created with existing profile.']
            : ['ok' => false, 'message' => RouterOsApi::trapMessage($created) ?: 'Failed to create hotspot user.'];
    }

    /** Disable (expiration/suspension) — managed secrets only. */
    public function disableCustomer(Customer $customer): array
    {
        return $this->toggleSecret($customer, true);
    }

    /** Enable (renewal/unsuspend) — managed secrets only. */
    public function enableCustomer(Customer $customer): array
    {
        return $this->toggleSecret($customer, false);
    }

    protected function toggleSecret(Customer $customer, bool $disable): array
    {
        $router = $customer->router;

        try {
            $api = RouterManager::api($router);
        } catch (MikroTikException $e) {
            return ['ok' => false, 'queued' => true, 'message' => $e->getMessage()];
        }

        $username = $customer->pppoe_username;
        $path = $customer->connection_type === 'pppoe' ? '/ppp/secret' : '/ip/hotspot/user';
        $expectedComment = 'MINJU:' . $customer->customer_id;

        $rows = $api->command($path . '/print', [], ['?name=' . $username]) ?? [];
        $api->disconnect();

        if ($rows === [] || !isset($rows[0]['.id'])) {
            return ['ok' => false, 'message' => 'Managed account not found on router. Run provisioning first.'];
        }

        $row = $rows[0];
        $comment = $row['comment'] ?? '';

        // SAFETY: never modify unmanaged users
        if (!str_starts_with($comment, 'MINJU:')) {
            return ['ok' => false, 'message' => 'Refused: this router account is NOT managed by MINJU (no MINJU comment tag).'];
        }

        $isDisabled = ($row['disabled'] ?? 'false') === 'true';
        if ($disable === $isDisabled) {
            return ['ok' => true, 'message' => $disable ? 'Already disabled.' : 'Already enabled.'];
        }

        try {
            $api = RouterManager::api($router);
            $set = $disable ? '=disabled=yes' : '=disabled=no';
            $res = $api->command($path . '/set', ['=.id=' . $row['.id'], $set]);
            $api->disconnect();

            return ($res === null || RouterOsApi::isTrap($res))
                ? ['ok' => false, 'message' => RouterOsApi::trapMessage($res) ?: 'MikroTik rejected the change.']
                : ['ok' => true, 'message' => $disable ? 'Account disabled on router.' : 'Account enabled on router.'];
        } catch (MikroTikException $e) {
            return ['ok' => false, 'queued' => true, 'message' => $e->getMessage()];
        }
    }

    /** Disconnect active PPPoE/hotspot session. */
    public function disconnectSession(Customer $customer): array
    {
        try {
            $api = RouterManager::api($customer->router);
        } catch (MikroTikException $e) {
            return ['ok' => false, 'queued' => true, 'message' => $e->getMessage()];
        }

        $username = $customer->pppoe_username;

        if ($customer->connection_type === 'pppoe') {
            $rows = $api->command('/ppp/active/print', [], ['?name=' . $username]) ?? [];
            foreach ($rows as $row) {
                if (isset($row['.id'])) {
                    $api->command('/ppp/active/remove', ['=.id=' . $row['.id']]);
                }
            }
        } else {
            $rows = $api->command('/ip/hotspot/active/print', [], ['?user=' . $username]) ?? [];
            foreach ($rows as $row) {
                if (isset($row['.id'])) {
                    $api->command('/ip/hotspot/active/remove', ['=.id=' . $row['.id']]);
                }
            }
        }

        $api->disconnect();
        return ['ok' => true, 'message' => 'Active session removed (if any).'];
    }

    /** Fetch existing profiles from the router (pppoe/hotspot). */
    public function fetchProfiles(Router $router, string $type = 'pppoe'): array
    {
        try {
            $api = RouterManager::api($router);
        } catch (MikroTikException $e) {
            throw $e;
        }

        $rows = $this->profileRows($api, $type);
        $api->disconnect();

        return $this->mapProfiles($rows);
    }

    /**
     * Make sure the requested profile exists on the router and return it.
     *
     * A plan may reference a profile that was never created (new PPPoE plan),
     * so it is created here — inheriting addressing from an existing profile —
     * which is what lets the customer actually connect.
     *
     * @return array{created: bool, profile: array|null}
     */
    public function ensureProfile(Router $router, string $type, string $name, ?string $rateLimit = null): array
    {
        $api = RouterManager::api($router);

        try {
            return $this->ensureProfileOn($api, $type, $name, $rateLimit);
        } finally {
            $api->disconnect();
        }
    }

    /**
     * Same as ensureProfile() but reuses an already-open API connection.
     *
     * @return array{created: bool, profile: array|null}
     */
    public function ensureProfileOn(RouterOsApi $api, string $type, string $name, ?string $rateLimit = null): array
    {
        $rows = $this->profileRows($api, $type);
        $existing = $this->mapProfiles($rows);

        foreach ($existing as $profile) {
            if ($profile['name'] === $name) {
                return ['created' => false, 'profile' => $profile];
            }
        }

        $path = $type === 'pppoe' ? '/ppp/profile/add' : '/ip/hotspot/profile/add';
        $attributes = ['=name=' . $name, '=comment=MINJU:plan'];

        if ($rateLimit !== null && $rateLimit !== '') {
            $attributes[] = '=rate-limit=' . $rateLimit;
        }

        if ($type === 'pppoe') {
            // Inherit addressing from an existing profile so PPPoE secrets work.
            foreach ($existing as $donor) {
                if (! empty($donor['local_address']) || ! empty($donor['remote_address'])) {
                    if (! empty($donor['local_address'])) {
                        $attributes[] = '=local-address=' . $donor['local_address'];
                    }
                    if (! empty($donor['remote_address'])) {
                        $attributes[] = '=remote-address=' . $donor['remote_address'];
                    }
                    break;
                }
            }
        }

        $result = $api->command($path, $attributes);

        if (RouterOsApi::isTrap($result)) {
            throw new MikroTikException(
                RouterOsApi::trapMessage($result) ?: "MikroTik rejected the profile \"{$name}\"."
            );
        }

        return ['created' => true, 'profile' => ['name' => $name, 'raw' => []]];
    }

    /** Raw profile rows from the router for the given protocol. */
    protected function profileRows(RouterOsApi $api, string $type): array
    {
        $path = $type === 'pppoe' ? '/ppp/profile/print' : '/ip/hotspot/profile/print';

        return $api->command($path) ?? [];
    }

    /** RouterOS rate-limit string for a plan, e.g. "40M/40M". */
    public function rateLimitFor(?object $package): ?string
    {
        if (! $package || ! $package->download_speed) {
            return null;
        }

        $format = static function (int $kbps): string {
            return rtrim(rtrim(number_format($kbps / 1000, 2, '.', ''), '0'), '.') . 'M';
        };

        $download = $format((int) $package->download_speed);
        $upload = $format((int) ($package->upload_speed ?: $package->download_speed));

        return $download . '/' . $upload;
    }

    /** Normalise raw rows into the shape used by the plan form. */
    protected function mapProfiles(array $rows): array
    {
        $profiles = [];

        foreach ($rows as $row) {
            if (isset($row['.id']) && ($row['!type'] ?? '') !== '!trap') {
                $profiles[] = [
                    'name' => $row['name'] ?? '',
                    'rate_limit' => $row['rate-limit'] ?? null,
                    'local_address' => $row['local-address'] ?? null,
                    'remote_address' => $row['remote-address'] ?? null,
                    'raw' => $row,
                ];
            }
        }

        return $profiles;
    }

    /** List active sessions. */
    public function activeSessions(Router $router): array
    {
        try {
            $api = RouterManager::api($router);
        } catch (MikroTikException $e) {
            throw $e;
        }

        $pppoe = $api->command('/ppp/active/print') ?? [];
        $hotspot = $api->command('/ip/hotspot/active/print') ?? [];
        $api->disconnect();

        return ['pppoe' => $pppoe, 'hotspot' => $hotspot];
    }

    /** System info: version, board, CPU, memory, uptime, identity. */
    public function systemInfo(Router $router): array
    {
        $api = RouterManager::api($router);

        $res = $api->command('/system/resource/print')[0] ?? [];
        $ident = $api->command('/system/identity/print')[0] ?? [];
        $routerboard = $api->command('/system/routerboard/print')[0] ?? [];
        $api->disconnect();

        return [
            'identity' => $ident['name'] ?? null,
            'version' => $res['version'] ?? null,
            'board_name' => $res['board-name'] ?? ($routerboard['model'] ?? null),
            'cpu_load' => $res['cpu-load'] ?? null,
            'cpu_count' => $res['cpu-count'] ?? null,
            'free_memory' => $res['free-memory'] ?? null,
            'total_memory' => $res['total-memory'] ?? null,
            'uptime' => $res['uptime'] ?? null,
            'architecture' => $res['architecture-name'] ?? null,
        ];
    }

    /** Interface list + traffic snapshot. */
    public function interfaces(Router $router): array
    {
        $api = RouterManager::api($router);
        $rows = $api->command('/interface/print') ?? [];
        $api->disconnect();

        $list = [];
        foreach ($rows as $row) {
            if (isset($row['name'])) {
                $list[] = [
                    'name' => $row['name'],
                    'type' => $row['type'] ?? null,
                    'running' => ($row['running'] ?? 'false') === 'true',
                    'disabled' => ($row['disabled'] ?? 'false') === 'true',
                    'rx_byte' => $row['rx-byte'] ?? 0,
                    'tx_byte' => $row['tx-byte'] ?? 0,
                ];
            }
        }

        return $list;
    }

    /** IP address list. */
    public function ipAddresses(Router $router): array
    {
        $api = RouterManager::api($router);
        $rows = $api->command('/ip/address/print') ?? [];
        $api->disconnect();

        $list = [];
        foreach ($rows as $row) {
            if (isset($row['address'])) {
                $list[] = [
                    'address' => $row['address'],
                    'interface' => $row['interface'] ?? null,
                    'network' => $row['network'] ?? null,
                    'disabled' => ($row['disabled'] ?? 'false') === 'true',
                ];
            }
        }

        return $list;
    }

    /** DHCP leases. */
    public function dhcpLeases(Router $router): array
    {
        $api = RouterManager::api($router);
        $rows = $api->command('/ip/dhcp-server/lease/print') ?? [];
        $api->disconnect();

        return array_values(array_filter($rows, fn ($r) => isset($r['address'])));
    }

    /** Reboot router — requires explicit authorization flag. */
    public function reboot(Router $router, bool $authorized): array
    {
        if (!$authorized) {
            return ['ok' => false, 'message' => 'Reboot requires explicit authorization.'];
        }

        try {
            $api = RouterManager::api($router);
            $api->command('/system/reboot');
            $api->disconnect();
            return ['ok' => true, 'message' => 'Reboot command sent.'];
        } catch (MikroTikException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}