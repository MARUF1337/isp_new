<?php

namespace App\Services\MikroTik;

use App\Models\Router;
use Illuminate\Support\Facades\Crypt;

/**
 * Builds connections from Router records and exposes typed helpers.
 * Credentials are decrypted only in memory; never logged or echoed.
 */
class RouterManager
{
    public static function api(Router $router): RouterOsApi
    {
        $api = new RouterOsApi;

        $password = '';
        try {
            $password = Crypt::decryptString($router->password_encrypted);
        } catch (\Throwable) {
            $password = ''; // wrong key — login will fail with clear error
        }

        $ok = $api->connect(
            host: $router->host,
            port: (int) $router->port,               // ANY custom port
            username: $router->username,
            password: $password,
            timeout: (int) $router->connection_timeout,
            ssl: $router->protocol === 'api-ssl',
        );

        if (!$ok) {
            throw new MikroTikException($api->error ?: 'Unable to connect to router.');
        }

        return $api;
    }

    public static function test(Router $router): array
    {
        $result = [
            'dns' => null,
            'tcp' => null,
            'tls' => null,
            'auth' => null,
            'permissions' => null,
            'response_ms' => null,
            'ok' => false,
        ];

        // 1) DNS resolution (only for hostnames)
        $ip = $router->host;
        if (!filter_var($router->host, FILTER_VALIDATE_IP)) {
            $resolved = @dns_get_record($router->host, DNS_A);
            if ($resolved) {
                $ip = $resolved[0]['ip'] ?? $router->host;
                $result['dns'] = ['ok' => true, 'message' => "Resolved to {$ip}."];
            } else {
                $result['dns'] = ['ok' => false, 'message' => 'Hostname could not be resolved from the hosting server.'];
                return $result;
            }
        } else {
            $result['dns'] = ['ok' => true, 'message' => 'Host is a literal IP; DNS not required.'];
        }

        // 2) TCP connectivity on the configured (possibly custom) port
        $tcp = RouterOsApi::tcpTest($ip, (int) $router->port, (int) $router->connection_timeout);
        $result['tcp'] = $tcp;
        if (!$tcp['ok']) {
            return $result;
        }

        // 3) TLS when applicable
        if ($router->protocol === 'api-ssl') {
            $result['tls'] = ['ok' => true, 'message' => 'TLS handshake will occur during login (self-signed accepted).'];
        }

        // 4) API authentication + response time
        $start = microtime(true);
        try {
            $api = self::api($router);
            $elapsed = (int) ((microtime(true) - $start) * 1000);
            $result['response_ms'] = $elapsed;
            $result['auth'] = ['ok' => true, 'message' => "API authentication successful ({$elapsed} ms)."];

            // 5) Permission probe: read system resource (read policy)
            $rows = $api->command('/system/resource/print');
            if ($rows !== null && isset($rows[0]['board-name'])) {
                $result['permissions'] = ['ok' => true, 'message' => 'Read policy OK. Board: ' . $rows[0]['board-name'] . ', RouterOS: ' . ($rows[0]['version'] ?? '?')];
                $result['ok'] = true;
                $result['system'] = [
                    'version' => $rows[0]['version'] ?? null,
                    'board_name' => $rows[0]['board-name'] ?? null,
                    'cpu_load' => $rows[0]['cpu-load'] ?? null,
                    'free_memory' => $rows[0]['free-memory'] ?? null,
                    'total_memory' => $rows[0]['total-memory'] ?? null,
                    'uptime' => $rows[0]['uptime'] ?? null,
                    'identity' => $rows[0]['identity'] ?? null,
                ];
            } else {
                $result['permissions'] = ['ok' => false, 'message' => $api->error ?: 'Could not read /system/resource (missing read policy?).'];
            }

            $api->disconnect();
        } catch (MikroTikException $e) {
            $result['auth'] = ['ok' => false, 'message' => $e->getMessage()];
        }

        return $result;
    }
}