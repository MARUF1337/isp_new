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
    protected function connect(Router $router): RouterOsApi
    {
        return RouterManager::api($router);
    }

    /** Create (or verify existing) PPP secret / hotspot user for a customer. */
    public function provisionCustomer(Customer $customer): array
    {
        $router = $customer->router;

        $pending = in_array($customer->status, ['pending_activation', 'suspended'], true);
        $profileName = $pending ? RouterProfile::expiredFor($customer)?->name : $customer->package?->routerProfile?->name;
        if (!$profileName) {
            return ['ok' => false, 'message' => $pending ? 'No expired profile configured.' : 'Package has no mapped MikroTik profile.'];
        }

        try {
            $api = $this->connect($router);
        } catch (MikroTikException $e) {
            return ['ok' => false, 'queued' => true, 'message' => $e->getMessage()];
        }

        try {
            // Never create an expired profile using the paid plan's speed or addresses.
            if (!$pending) {
                $this->ensureProfileOn($api, $customer->connection_type, $profileName, $this->rateLimitFor($customer->package));
            }

            $path = $customer->connection_type === 'pppoe' ? '/ppp/secret' : '/ip/hotspot/user';
            $username = $customer->pppoe_username;
            $rows = $api->command($path.'/print', [], ['?name='.$username]);
            if (!$rows || RouterOsApi::isTrap($rows)) {
                return ['ok' => false, 'message' => RouterOsApi::trapMessage($rows) ?: 'Failed to check MikroTik account.'];
            }

            $existing = collect($rows)->first(fn ($row) => isset($row['.id']));
            $fields = ['=profile='.$profileName, '=password='.$customer->pppoe_password, '=disabled=no'];
            if ($existing) {
                if (($pending || $customer->connection_type === 'pppoe') && !$customer->ownsRouterComment($existing['comment'] ?? null)) {
                    return ['ok' => false, 'message' => 'Username already exists on this router.'];
                }
                if (($existing['profile'] ?? '') === $profileName && ($existing['disabled'] ?? 'false') === 'false') {
                    return ['ok' => true, 'message' => 'Profile already applied.'];
                }
                if ($customer->status === 'suspended' || blank($customer->pppoe_password)) {
                    $fields = ['=profile='.$profileName, '=disabled=no'];
                }
                $result = $api->command($path.'/set', array_merge(['=.id='.$existing['.id']], $fields));
            } else {
                if ($customer->status === 'suspended') {
                    return ['ok'=>false, 'message'=>'Managed account not found.'];
                }
                if ($customer->connection_type === 'pppoe') {
                    $fields[] = '=service=pppoe';
                }
                $result = $api->command($path.'/add', array_merge([
                    '=name='.$username, '=comment='.$customer->routerComment(),
                ], $fields));
            }

            if (!$result || RouterOsApi::isTrap($result)) {
                return ['ok' => false, 'message' => RouterOsApi::trapMessage($result) ?: 'Failed to apply MikroTik profile.'];
            }

            return ['ok' => true, 'message' => 'MikroTik profile applied.'];
        } catch (MikroTikException $e) {
            return ['ok' => false, 'queued' => true, 'message' => $e->getMessage()];
        } finally {
            $api->disconnect();
        }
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
            $api = $this->connect($router);
        } catch (MikroTikException $e) {
            return ['ok' => false, 'queued' => true, 'message' => $e->getMessage()];
        }

        $username = $customer->pppoe_username;
        $path = $customer->connection_type === 'pppoe' ? '/ppp/secret' : '/ip/hotspot/user';

        $rows = $api->command($path . '/print', [], ['?name=' . $username]) ?? [];
        $api->disconnect();

        if ($rows === [] || !isset($rows[0]['.id'])) {
            return ['ok' => false, 'message' => 'Managed account not found on router. Run provisioning first.'];
        }

        $row = $rows[0];
        $comment = $row['comment'] ?? '';

        // SAFETY: never modify unmanaged users
        if (!$customer->ownsRouterComment($comment)) {
            return ['ok' => false, 'message' => 'Refused: this router account is NOT managed by MINJU (no MINJU comment tag).'];
        }

        if (!$disable && isset($row['profile']) && $row['profile'] === RouterProfile::expiredFor($customer)?->name) {
            $result = $this->provisionCustomer($customer);
            return $result['ok'] ? $this->disconnectSession($customer) : $result;
        }

        $isDisabled = ($row['disabled'] ?? 'false') === 'true';

        // Expiry: also move the secret to the configured expired profile so the
        // router mirrors the billing panel state (renewal re-applies the paid profile).
        $attributes = [];
        $movedToExpired = false;
        if ($disable && $customer->status === 'expired'
            && ($expiredName = RouterProfile::expiredFor($customer)?->name)
            && ($row['profile'] ?? '') !== $expiredName) {
            $attributes[] = '=profile=' . $expiredName;
            $movedToExpired = true;
        }

        if ($disable === $isDisabled && !$movedToExpired) {
            return ['ok' => true, 'message' => $disable ? 'Already disabled.' : 'Already enabled.'];
        }

        if ($disable !== $isDisabled) {
            $attributes[] = $disable ? '=disabled=yes' : '=disabled=no';
        }

        try {
            $api = $this->connect($router);
            $res = $api->command($path . '/set', array_merge(['=.id=' . $row['.id']], $attributes));
            $api->disconnect();

            if ($res === null || RouterOsApi::isTrap($res)) {
                return ['ok' => false, 'message' => RouterOsApi::trapMessage($res) ?: 'MikroTik rejected the change.'];
            }

            return ['ok' => true, 'message' => $movedToExpired
                ? 'Account disabled and moved to the expired profile.'
                : ($disable ? 'Account disabled on router.' : 'Account enabled on router.')];
        } catch (MikroTikException $e) {
            return ['ok' => false, 'queued' => true, 'message' => $e->getMessage()];
        }
    }

    /** Disconnect active PPPoE/hotspot session. */
    public function disconnectSession(Customer $customer): array
    {
        try {
            $count = app(ClientConnection::class)->disconnect($customer);
            return ['ok'=>true, 'message'=>$count ? 'Session disconnected. The account remains unchanged.' : 'No active session found.'];
        } catch (MikroTikException $error) {
            return ['ok'=>false, 'message'=>$error->getMessage()];
        }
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

        $path = $type === 'pppoe' ? '/ppp/profile/add' : '/ip/hotspot/user/profile/add';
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
        $path = $type === 'pppoe' ? '/ppp/profile/print' : '/ip/hotspot/user/profile/print';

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
