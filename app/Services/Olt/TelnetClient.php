<?php

namespace App\Services\Olt;

/**
 * Minimal Telnet CLI client used to discover ONUs on an OLT.
 *
 * Flow: connect() -> login() -> exec('command') -> close().
 * Reads are idle-based: a reply is considered complete when the device stops
 * sending data for a moment, which works across vendor CLIs (Huawei, ZTE,
 * VSOL, C-Data, …) without needing a vendor-specific prompt regex.
 */
class TelnetClient
{
    /**
     * Pager markers across vendor CLIs: "--More--", "---more---",
     * "[More]", "more:" …
     */
    protected const PAGER_RE = '/(?:-{1,3}\s*more\b|\[\s*more\s*\]|more\s*:)/i';

    /** @var resource|null */
    protected $socket;

    protected string $lastPrompt = '';

    protected bool $closed = false;

    /** @throws OltConnectionException */
    public function connect(string $host, int $port, float $timeout = 5.0): void
    {
        $this->close();

        $errno = 0;
        $error = '';
        $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $error, $timeout);

        if (!is_resource($socket)) {
            throw new OltConnectionException("could not reach {$host}:{$port}".($error ? " — {$error}" : ''));
        }

        stream_set_timeout($socket, 0, 200000);
        $this->socket = $socket;
        $this->lastPrompt = '';
        $this->closed = false;

        // Negotiate telnet options - refuse all (send WONT) to avoid VTY issues
        $this->negotiateTelnetOptions();
    }

    /**
     * Handle telnet option negotiation - refuse all options (send WONT).
     * Some VTYs (Aveis) need this to properly process commands with spaces.
     */
    protected function negotiateTelnetOptions(): void
    {
        if (!is_resource($this->socket)) {
            return;
        }

        // Read initial negotiation data
        $start = microtime(true);
        while ((microtime(true) - $start) < 1.0) {
            $read = [$this->socket];
            $write = null;
            $except = null;
            $selected = @stream_select($read, $write, $except, 0, 200000);
            if ($selected > 0) {
                $chunk = @fread($this->socket, 8192);
                if ($chunk === '' || $chunk === false) {
                    break;
                }
                // Respond to any DO/DONT with WONT, WILL/WONT with DONT
                $this->handleTelnetNegotiation($chunk);
            } else {
                break;
            }
        }
    }

    /**
     * Process telnet IAC negotiations and respond appropriately.
     * Refuse all options to keep the connection in basic NVT mode.
     */
    protected function handleTelnetNegotiation(string $data): void
    {
        $response = '';
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $byte = ord($data[$i]);
            if ($byte === 0xFF) { // IAC
                if ($i + 2 < $len) {
                    $cmd = ord($data[$i + 1]);
                    $opt = ord($data[$i + 2]);
                    // Respond to DO (0xFD) -> WONT (0xFC)
                    // Respond to DONT (0xFE) -> WONT (0xFC)
                    // Respond to WILL (0xFB) -> DONT (0xFE)
                    // Respond to WONT (0xFC) -> DONT (0xFE)
                    if ($cmd === 0xFD || $cmd === 0xFE) { // DO or DONT
                        $response .= chr(0xFF).chr(0xFC).chr($opt); // IAC WONT opt
                    } elseif ($cmd === 0xFB || $cmd === 0xFC) { // WILL or WONT
                        $response .= chr(0xFF).chr(0xFE).chr($opt); // IAC DONT opt
                    }
                    $i += 2;
                }
            }
        }
        if ($response !== '') {
            @fwrite($this->socket, $response);
            @fflush($this->socket);
        }
    }

    /** @throws OltConnectionException */
    public function login(string $username, string $password, float $timeout = 8.0): void
    {
        $this->requireSocket();

        $needles = ['login:', 'username:', 'password:', '#', '>', '$'];
        $text = $this->readUntil($needles, 1.0, $timeout);

        // Some CLIs stay silent until Enter is pressed.
        if (trim($text) === '' && ! $this->closed) {
            $this->write("\r\n");
            $text = $this->readUntil($needles, 1.0, 4.0);
        }

        if (preg_match('/(login|username)\s*:/i', $text)) {
            $this->write($username."\r\n");
            $text = $this->readUntil(['password:', '#', '>', '$'], 1.0, 5.0);
        }

        if (preg_match('/password\s*:/i', $text)) {
            $this->write($password."\r\n");
            $text = $this->readUntil(['#', '>', '$'], 1.0, 6.0);
        }

        $this->lastPrompt = self::promptChar($text);

        if ($this->lastPrompt === '') {
            throw new OltConnectionException(trim($text) === ''
                ? 'no response from device'
                : 'no CLI prompt after login — got: '.mb_substr(trim($text), 0, 120));
        }
    }

    /** The prompt character ('#', '>' or '$') of the last read, if any. */
    public function lastPrompt(): string
    {
        return $this->lastPrompt;
    }

    /**
     * Send one CLI command and return the raw reply (echo + output + prompt),
     * advancing "--More--" pagers automatically.
     *
     * @throws OltConnectionException when the device closes the connection
     */
    public function exec(string $command, float $idle = 0.8, float $max = 12.0): string
    {
        $this->requireSocket();
        $this->writeLine($command);

        $text = $this->readUntil(null, $idle, $max);

        $pages = 0;
        while ($pages < 25 && ! $this->closed && preg_match(self::PAGER_RE, $text)) {
            $this->write(' ');
            $text .= $this->readUntil(null, $idle, $max);
            $pages++;
        }

        $this->lastPrompt = self::promptChar($text);

        if ($text === '' && $this->closed) {
            throw new OltConnectionException('connection closed by device');
        }

        return $text;
    }

    public function close(): void
    {
        if (is_resource($this->socket)) {
            @fclose($this->socket);
        }
        $this->socket = null;
        $this->lastPrompt = '';
        $this->closed = false;
    }

    /** @throws OltConnectionException */
    protected function requireSocket(): void
    {
        if (!is_resource($this->socket)) {
            throw new OltConnectionException('not connected');
        }
    }

    protected function write(string $data): void
    {
        $this->requireSocket();
        @fwrite($this->socket, $data);
        @fflush($this->socket);

        // Check for any telnet negotiation responses
        $read = [$this->socket];
        $write = null;
        $except = null;
        $selected = @stream_select($read, $write, $except, 0, 50000);
        if ($selected > 0) {
            $chunk = @fread($this->socket, 8192);
            if ($chunk !== '' && $chunk !== false) {
                $this->handleTelnetNegotiation($chunk);
            }
        }
    }

    /**
     * Send a command line. Some device VTYs (Aveis) drop spaces between
     * words when sent char-by-char. Send the full line + newline in one write.
     */
    protected function writeLine(string $line): void
    {
        // Send command + newline in ONE write - Aveis VTY needs this
        $this->requireSocket();
        @fwrite($this->socket, $line."\r\n");
        @fflush($this->socket);
        usleep(200000); // 200ms after sending
    }

    /**
     * Read until one of $needles appears (case-insensitive), or — when $needles
     * is null — until the device has been silent for $idle seconds.
     */
    protected function readUntil(?array $needles, float $idle, float $max): string
    {
        $this->requireSocket();

        $buffer = '';
        $start = microtime(true);
        $lastData = $start;
        $needles = $needles === null ? null : array_map('strtolower', $needles);

        while ((microtime(true) - $start) < $max) {
            if ($needles !== null) {
                foreach ($needles as $needle) {
                    if ($needle !== '' && stripos($buffer, $needle) !== false) {
                        return $buffer;
                    }
                }
            }

            $read = [$this->socket];
            $write = null;
            $except = null;
            $selected = @stream_select($read, $write, $except, 0, 200000);

            if ($selected === false) {
                break;
            }

            if ($selected > 0) {
                $chunk = @fread($this->socket, 8192);
                if ($chunk === '' || $chunk === false) {
                    $this->closed = true; // connection closed by device
                    break;
                }
                $buffer .= self::clean($chunk);
                $lastData = microtime(true);
                continue;
            }

            if ($buffer !== '' && (microtime(true) - $lastData) >= $idle) {
                break;
            }
        }

        return $buffer;
    }

    /** Strip telnet IAC negotiation bytes, NULs and ANSI escape codes. */
    protected static function clean(string $data): string
    {
        $data = preg_replace('/\xFF[\xFB-\xFE][\x00-\xFF]/', '', $data) ?? $data;
        $data = str_replace("\x00", '', $data);
        $data = preg_replace('/\x1B\[[0-9;?]*[ -\/]*[@-~]/', '', $data) ?? $data;
        $data = preg_replace('/\x1B\][^\x07]*\x07/', '', $data) ?? $data;

        return $data;
    }

    /** Last non-whitespace char of the reply when it is a prompt ('#', '>', '$'). */
    protected static function promptChar(string $text): string
    {
        $trimmed = rtrim($text);
        if ($trimmed === '') {
            return '';
        }

        $last = substr($trimmed, -1);

        return in_array($last, ['#', '>', '$'], true) ? $last : '';
    }
}
