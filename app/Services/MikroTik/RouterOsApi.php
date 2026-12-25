<?php

namespace App\Services\MikroTik;

/**
 * Pure-PHP MikroTik RouterOS API client.
 *
 * Supports RouterOS 6 & 7, API (tcp) and API-SSL (tls), and ANY custom port.
 * Default ports: 8728 (API), 8729 (API-SSL) — but every connection uses the
 * port configured on the router record, which may be anything from 1-65535.
 *
 * No RADIUS. No external auth services. Direct MikroTik API only.
 */
class RouterOsApi
{
    protected $socket = null;

    protected bool $connected = false;

    protected int $timeout;

    public string $error = '';

    protected bool $ssl = false;

    /**
     * Open a connection to the router.
     *
     * @param  string  $host      IP address or hostname
     * @param  int     $port      ANY custom port (default 8728 / 8729 handled by caller)
     * @param  string  $username
     * @param  string  $password
     * @param  int     $timeout   seconds
     * @param  bool    $ssl       use API-SSL
     */
    public function connect(
        string $host,
        int $port,
        string $username,
        string $password,
        int $timeout = 10,
        bool $ssl = false
    ): bool {
        $this->ssl = $ssl;
        $this->timeout = $timeout;
        $this->error = '';
        $this->connected = false;

        $transport = $ssl ? 'ssl' : 'tcp';
        $target = sprintf('%s://%s:%d', $transport, $host, $port);

        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
                'crypto_method' => STREAM_CRYPTO_METHOD_TLS_CLIENT,
            ],
            'socket' => [
                'connect_timeout' => $timeout,
            ],
        ]);

        $this->socket = @stream_socket_client(
            $target,
            $errno,
            $errstr,
            $timeout,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if ($this->socket === false) {
            $this->error = $this->humanizeConnectionError($errno, $errstr);
            return false;
        }

        stream_set_timeout($this->socket, $timeout);

        // For ssl:// transport the handshake already happened. For tcp we are done too.
        if (!$this->login($username, $password)) {
            $this->disconnect();
            return false;
        }

        $this->connected = true;
        return true;
    }

    public function isConnected(): bool
    {
        return $this->connected && is_resource($this->socket);
    }

    public function disconnect(): void
    {
        if (is_resource($this->socket)) {
            @fclose($this->socket);
        }
        $this->socket = null;
        $this->connected = false;
    }

    /**
     * Login. RouterOS 6.43+ and 7.x use plain =name/=password.
     * Falls back to legacy challenge-response (pre 6.43) when needed.
     *
     * Note: read() stores the sentence marker under the '!type' key
     * (e.g. ['!type' => '!done']), so every marker check must use '!type'.
     */
    protected function login(string $username, string $password): bool
    {
        // Modern plain login
        $this->write('/login', false);
        $this->write('=name=' . $username, false);
        $this->write('=password=' . $password, false);
        $this->write('', true);

        $response = $this->read();

        if ($response === null) {
            $this->error = $this->error !== '' ? $this->error : 'No response from router during login (connection timeout).';
            return false;
        }

        $challenge = null;

        foreach ($response as $word) {
            if (! is_array($word)) {
                continue;
            }

            $type = $word['!type'] ?? '';

            if ($type === '!trap' || $type === '!fatal') {
                $this->error = 'Authentication failed: ' . ($word['message'] ?? 'invalid username or password');
                return false;
            }

            if ($type === '!done') {
                // Pre-6.43 routers answer the plain login with a challenge in =ret=
                if (! empty($word['ret'])) {
                    $challenge = $word['ret'];
                    break;
                }

                return true;
            }
        }

        // Legacy challenge login (RouterOS < 6.43)
        if ($challenge !== null) {
            $hash = md5(chr(0) . $password . pack('H*', $challenge));
            $this->write('/login', false);
            $this->write('=name=' . $username, false);
            $this->write('=response=00' . $hash, false);
            $this->write('', true);

            $response = $this->read();
            foreach ((array) $response as $word) {
                if (! is_array($word)) {
                    continue;
                }

                $type = $word['!type'] ?? '';

                if ($type === '!trap' || $type === '!fatal') {
                    $this->error = 'Authentication failed: ' . ($word['message'] ?? 'invalid credentials');
                    return false;
                }

                if ($type === '!done') {
                    return true;
                }
            }
        }

        $this->error = 'Login failed: unexpected router response. Verify this port runs the RouterOS "api" service '
            .'(not winbox/www), and that the API user exists with the "api" policy.';
        return false;
    }

    /**
     * True when a decoded reply contains a !trap / !fatal sentence.
     */
    public static function isTrap(?array $rows): bool
    {
        foreach ((array) $rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $type = $row['!type'] ?? '';
            if ($type === '!trap' || $type === '!fatal') {
                return true;
            }
        }

        return false;
    }

    /** Trap/fatal message of a failed reply, when present. */
    public static function trapMessage(?array $rows): string
    {
        foreach ((array) $rows as $row) {
            if (is_array($row) && in_array($row['!type'] ?? '', ['!trap', '!fatal'], true)) {
                return (string) ($row['message'] ?? 'Router rejected the command.');
            }
        }

        return '';
    }

    /**
     * Execute a command. $attributes are words like "=name=user".
     * Returns array of rows (assoc arrays). Each row includes '!done' marker entries merged.
     *
     * @param  string  $command    e.g. "/ppp/secret/print"
     * @param  array   $attributes e.g. ["=name=john", "=password=secret"]
     * @param  array   $queries    e.g. ["?name=john"]
     * @return array|null null on failure (see $error)
     */
    public function command(string $command, array $attributes = [], array $queries = []): ?array
    {
        if (!$this->isConnected()) {
            $this->error = 'Not connected.';
            return null;
        }

        $this->write($command, false);
        foreach ($queries as $query) {
            $this->write($query, false);
        }
        foreach ($attributes as $attr) {
            $this->write($attr, false);
        }
        $this->write('', true);

        return $this->read();
    }

    /**
     * Write a word (length-prefixed) to the socket.
     */
    public function write(string $word, bool $endOfSentence = true): bool
    {
        if (!is_resource($this->socket)) {
            $this->error = 'Socket not open.';
            return false;
        }

        $data = $this->encodeLength(strlen($word)) . $word . ($endOfSentence ? "\x00" : '');

        $total = strlen($data);
        $written = 0;
        while ($written < $total) {
            $n = @fwrite($this->socket, substr($data, $written));
            if ($n === false || $n === 0) {
                $this->error = 'Failed to write to socket (router unreachable).';
                return false;
            }
            $written += $n;
        }

        return true;
    }

    /**
     * Read a full response (until !done / !trap block ends).
     * Returns array of assoc arrays; null on transport failure.
     */
    public function read(): ?array
    {
        if (!is_resource($this->socket)) {
            $this->error = 'Socket not open.';
            return null;
        }

        $response = [];
        $current = [];

        while (true) {
            $length = $this->readLength();
            if ($length === null) {
                $this->error = $this->error !== '' ? $this->error : 'Connection closed or timed out while reading (check port/timeout).';
                return null;
            }

            if ($length === 0) {
                // end of sentence
                if ($current !== []) {
                    $response[] = $current;
                    $current = [];
                    // After !done ends a reply, stop reading.
                    $lastType = $response[count($response) - 1]['!type'] ?? '';
                    if ($lastType === '!done' || $lastType === '!trap' || $lastType === '!fatal') {
                        break;
                    }
                }
                continue;
            }

            $word = $this->readRaw($length);
            if ($word === null) {
                $this->error = 'Connection closed or timed out while reading word.';
                return null;
            }

            if (str_starts_with($word, '!fatal')) {
                $this->error = 'Router fatal: ' . substr($word, 7);
                return null;
            }

            if (str_starts_with($word, '!')) {
                // type marker: !done, !re, !trap, !fatal
                $current['!type'] = $word;
                // keep reading following key=value words until empty sentence
                continue;
            }

            if (in_array(strtolower($word), ['done', 're', 'trap', 'fatal', 'begin', 'data'], true)) {
                // Very old RouterOS replies omit the leading '!'
                $current['!type'] = '!' . strtolower($word);
                continue;
            }

            if (str_starts_with($word, '=')) {
                $pair = substr($word, 1);
                $pos = strpos($pair, '=');
                if ($pos === false) {
                    $current[$pair] = '';
                } else {
                    $current[substr($pair, 0, $pos)] = substr($pair, $pos + 1);
                }
            }
        }

        return $response;
    }

    protected function readRaw(int $length): ?string
    {
        $data = '';
        $remaining = $length;
        while ($remaining > 0) {
            $chunk = @fread($this->socket, $remaining);
            if ($chunk === false || $chunk === '') {
                return null;
            }
            $data .= $chunk;
            $remaining -= strlen($chunk);
        }

        return $data;
    }

    protected function readLength(): ?int
    {
        $byte = @fgetc($this->socket);
        if ($byte === false) {
            $this->error = 'Connection closed or timed out while reading length.';
            return null;
        }

        $len = ord($byte);

        if (($len & 0x80) === 0x00) {
            return $len;
        }
        if (($len & 0xC0) === 0x80) {
            $byte2 = @fgetc($this->socket);
            if ($byte2 === false) return null;
            return (($len & ~0xC0) << 8) + ord($byte2);
        }
        if (($len & 0xE0) === 0xC0) {
            $b2 = @fgetc($this->socket);
            $b3 = @fgetc($this->socket);
            if ($b2 === false || $b3 === false) return null;
            return (($len & ~0xE0) << 16) + (ord($b2) << 8) + ord($b3);
        }
        if (($len & 0xF0) === 0xE0) {
            $b2 = @fgetc($this->socket);
            $b3 = @fgetc($this->socket);
            $b4 = @fgetc($this->socket);
            if ($b2 === false || $b3 === false || $b4 === false) return null;
            return (($len & ~0xF0) << 24) + (ord($b2) << 16) + (ord($b3) << 8) + ord($b4);
        }
        if ($len === 0xF0) {
            $b2 = @fgetc($this->socket);
            $b3 = @fgetc($this->socket);
            $b4 = @fgetc($this->socket);
            $b5 = @fgetc($this->socket);
            if ($b2 === false || $b3 === false || $b4 === false || $b5 === false) return null;
            return (ord($b2) << 24) + (ord($b3) << 16) + (ord($b4) << 8) + ord($b5);
        }

        $this->error = 'Invalid length byte from router.';
        return null;
    }

    protected function encodeLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }
        if ($length < 0x4000) {
            return chr(($length >> 8) | 0x80) . chr($length & 0xFF);
        }
        if ($length < 0x200000) {
            return chr(($length >> 16) | 0xC0) . chr(($length >> 8) & 0xFF) . chr($length & 0xFF);
        }
        if ($length < 0x10000000) {
            return chr(($length >> 24) | 0xE0) . chr(($length >> 16) & 0xFF) . chr(($length >> 8) & 0xFF) . chr($length & 0xFF);
        }

        return chr(0xF0) . pack('N', $length);
    }

    /**
     * Convert low-level socket errors to operator-friendly diagnostics,
     * distinguishing hosting firewall vs router firewall vs credentials vs timeout.
     */
    protected function humanizeConnectionError(int $errno, string $errstr): string
    {
        $msg = strtolower($errstr);

        if (str_contains($msg, 'timed out') || str_contains($msg, 'timeout') || $errno === 10060) {
            return 'Connection timed out: the router did not answer. Possible causes: (1) hosting provider firewall blocks outbound connections on this port, (2) router firewall / input chain drops your server IP, (3) wrong IP or port, (4) router offline.';
        }

        if (str_contains($msg, 'refused') || $errno === 10061 || $errno === 111) {
            return 'Connection refused: host reachable but nothing listening on this port. Check the API service is enabled (/ip service enable api) and the port number is correct.';
        }

        if (str_contains($msg, 'could not resolve') || str_contains($msg, 'name or service not known') || $errno === 0) {
            return 'DNS resolution failed: hostname could not be resolved from the hosting server. Verify the hostname or use the router IP.';
        }

        if (str_contains($msg, 'unreachable') || $errno === 10065 || $errno === 113) {
            return 'Network unreachable: no route from the hosting network to this private IP. Private IPs only work when the hosting network provides a valid route; prefer a public IP or hostname.';
        }

        if (str_contains($msg, 'ssl') || str_contains($msg, 'tls') || str_contains($msg, 'certificate')) {
            return 'TLS handshake failed: router API-SSL certificate may be invalid/expired or API-SSL service is disabled on the router.';
        }

        return "Connection failed ({$errno}): {$errstr}";
    }

    /**
     * Helpful for the diagnostics page: raw TCP connect test to any host/port.
     */
    public static function tcpTest(string $host, int $port, int $timeout = 5): array
    {
        $target = sprintf('tcp://%s:%d', $host, $port);
        $socket = @stream_socket_client($target, $errno, $errstr, $timeout);

        if ($socket) {
            fclose($socket);
            return ['ok' => true, 'message' => "TCP port {$port} reachable."];
        }

        return ['ok' => false, 'message' => (new self)->humanizeConnectionError($errno, $errstr)];
    }

    public function __destruct()
    {
        $this->disconnect();
    }
}