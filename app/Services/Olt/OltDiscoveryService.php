<?php

namespace App\Services\Olt;

use App\Models\OltDevice;
use App\Models\OnuDevice;
use Illuminate\Support\Facades\Log;

/**
 * Discovers ONUs on an OLT over its Telnet CLI (works even when the PHP SNMP
 * extension is not installed) and upserts them into onu_devices.
 *
 * Brand is auto-detected from the version/banner output, then a brand-specific
 * set of `show/display onu` commands is tried until one returns parseable rows.
 */
class OltDiscoveryService
{
    /** Candidate discovery commands per detected brand, tried in order. */
    protected const ONU_COMMANDS = [
        'huawei' => ['display ont info', 'display gpon onu-state', 'display ont autofind all'],
        'zte' => ['show gpon onu', 'show gpon onu-state', 'show interface gpon-onu'],
        'vsol' => ['show onu', 'show gpon onu', 'display onu'],
        'cdata' => ['show onu', 'show gpon onu information', 'show gpon onu'],
        'bdcom' => ['show gpon onu', 'show onu'],
        'fiberhome' => ['show onu', 'display onu', 'show gpon onu'],
        'nokia' => ['display ont info', 'show onu'],
        'generic' => ['show onu', 'show gpon onu', 'display onu', 'display ont info', 'show gpon onu-state', 'display gpon onu-state'],
    ];

    /**
     * EPON variants, used when the OLT's PON Type is set to EPON (VSOL and
     * friends expose different CLI tables for EPON vs GPON).
     */
    protected const EPON_COMMANDS = [
        'huawei' => ['display epon onu-info', 'display epon onu-state', 'display epon onu-information'],
        'zte' => ['show epon onu', 'show epon onu-state', 'show interface epon-onu'],
        'vsol' => ['show epon onu', 'show epon onu-information', 'display epon onu'],
        'cdata' => ['show epon onu', 'show epon onu-information', 'show onu'],
        'bdcom' => ['show epon onu', 'show onu'],
        'fiberhome' => ['show epon onu', 'display epon onu', 'show onu'],
        'nokia' => ['display epon onu-info', 'show epon onu'],
        'generic' => ['show epon onu', 'display epon onu', 'show epon state', 'show epon onu-information', 'show onu'],
    ];

    /** Brand detection keywords, matched against version/banner output. */
    protected const BRAND_KEYWORDS = [
        'huawei' => ['huawei', 'smartax', 'ma568', 'ma580', 'ma560'],
        'zte' => ['zte', 'zxan', 'c300', 'c600', 'c650', 'c800'],
        'vsol' => ['vsol'],
        'cdata' => ['c-data', 'cdata'],
        'bdcom' => ['bdcom'],
        'fiberhome' => ['fiberhome', 'an5516', 'an5800', 'an600'],
        'nokia' => ['nokia', 'alcatel', 'isam', '7360'],
    ];

    public function __construct(protected TelnetClient $telnet)
    {
    }

    /**
     * Connect to the OLT, discover ONUs and sync them into the database.
     *
     * @return array{ok: bool, brand: ?string, found: int, online: int, offline: int, unknown: int, message: string, raw: string}
     */
    public function sync(OltDevice $olt): array
    {
        $empty = ['brand' => null, 'found' => 0, 'online' => 0, 'offline' => 0, 'unknown' => 0, 'raw' => ''];

        if (blank($olt->telnet_username) || blank($olt->telnet_password)) {
            return $empty + ['ok' => false, 'message' => 'Telnet credentials are not configured for this OLT — ONU discovery needs CLI access. Add the Telnet username/password in Edit OLT.'];
        }

        try {
            $this->telnet->connect($olt->host, $olt->telnet_port ?: 23, 6.0);
            $this->telnet->login($olt->telnet_username, $olt->telnet_password);
        } catch (OltConnectionException $e) {
            $this->safeClose();

            return $empty + ['ok' => false, 'message' => 'Telnet connection failed: '.$e->getMessage()];
        }

        try {
            $this->prepareSession();

            $brand = self::detectBrand($this->readVersion());
            $ponType = $olt->pon_type === 'epon' ? 'epon' : 'gpon';
            [$rows, $raw] = $this->discover($brand, $ponType);
            $raw = mb_substr($raw, -2000);

            $online = 0;
            $offline = 0;
            $unknown = 0;
            $serials = [];

            foreach ($rows as $row) {
                $serials[] = $row['serial'];
                if ($row['is_online'] === true) {
                    $online++;
                } elseif ($row['is_online'] === false) {
                    $offline++;
                } else {
                    $unknown++;
                }
                $this->upsert($olt, $row);
            }

            $found = count($rows);

            // ONUs that vanished from the OLT output are no longer online.
            if ($found > 0) {
                OnuDevice::where('olt_id', $olt->id)
                    ->whereNotIn('serial_number', $serials)
                    ->where('is_online', true)
                    ->update(['is_online' => false]);
            }

            $olt->forceFill(['is_online' => true, 'last_connected_at' => now()])->save();

            $message = $found === 0
                ? 'Connected (brand: '.$brand.') but no ONUs could be parsed from the CLI output — check the preview below; the command set may need adjusting for this firmware.'
                : 'Brand: '.ucfirst($brand)." · {$found} ONUs found · {$online} online · {$offline} offline · {$unknown} unknown";

            return [
                'ok' => true,
                'brand' => $brand,
                'found' => $found,
                'online' => $online,
                'offline' => $offline,
                'unknown' => $unknown,
                'message' => $message,
                'raw' => $raw,
            ];
        } catch (\Throwable $e) {
            Log::warning('OLT ONU discovery failed', ['olt_id' => $olt->id, 'error' => $e->getMessage()]);

            return $empty + ['ok' => false, 'message' => 'Discovery failed: '.$e->getMessage()];
        } finally {
            $this->safeClose();
        }
    }

    /** Best-effort privileged mode + no-pagination so replies are not truncated. */
    protected function prepareSession(): void
    {
        if ($this->telnet->lastPrompt() === '>') {
            $out = $this->telnet->exec('enable');
            if (preg_match('/password/i', $out)) {
                $this->telnet->exec(''); // try an empty enable password
            }
        }

        $this->telnet->exec('terminal length 0');
    }

    protected function readVersion(): string
    {
        $text = '';

        foreach (['show version', 'display version', 'show system'] as $command) {
            $out = $this->telnet->exec($command);
            $text .= "\n".$out;

            if (trim($out) !== '' && !self::looksLikeError($out)) {
                break;
            }
        }

        return $text;
    }

    /**
     * Try brand-specific (then generic) discovery commands until one parses.
     * The command set follows the OLT's PON Type (GPON vs EPON).
     *
     * @return array{0: list<array{serial: string, pon_port: ?string, onu_id: ?int, is_online: ?bool, rx_power: ?float, raw: string}>, 1: string}
     */
    protected function discover(string $brand, string $ponType): array
    {
        $primary = $ponType === 'epon'
            ? (self::EPON_COMMANDS[$brand] ?? self::EPON_COMMANDS['generic'])
            : (self::ONU_COMMANDS[$brand] ?? self::ONU_COMMANDS['generic']);

        $fallback = $ponType === 'epon' ? self::EPON_COMMANDS['generic'] : self::ONU_COMMANDS['generic'];

        $commands = $primary;
        foreach ($fallback as $command) {
            if (!in_array($command, $commands, true)) {
                $commands[] = $command;
            }
        }

        $lastRaw = '';
        foreach ($commands as $command) {
            $out = $this->telnet->exec($command);
            $lastRaw = $out;

            $rows = self::parseRows($out);
            if (count($rows) > 0) {
                return [$rows, $out];
            }
        }

        return [[], $lastRaw];
    }

    protected static function detectBrand(string $text): string
    {
        $lower = strtolower($text);

        foreach (self::BRAND_KEYWORDS as $brand => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($lower, $keyword)) {
                    return $brand;
                }
            }
        }

        return 'generic';
    }

    protected static function looksLikeError(string $output): bool
    {
        return (bool) preg_match('/unrecognized|unknown command|invalid (input|command|instruction)|syntax error|incomplete command|command not found/i', $output);
    }

    /**
     * Extract ONU rows (serial, PON port, ONU id, online state, RX power) from
     * raw CLI output. Tolerant of vendor table formats: any line that carries
     * a serial plus a port/id/status counts as one ONU.
     *
     * @return list<array{serial: string, pon_port: ?string, onu_id: ?int, is_online: ?bool, rx_power: ?float, raw: string}>
     */
    public static function parseRows(string $output): array
    {
        $rows = [];

        foreach (preg_split('/\r?\n/', $output) ?: [] as $line) {
            $line = trim(preg_replace('/\s+/', ' ', $line));

            if ($line === '' || preg_match('/^(?:--\s*more|more\s*:|\s*[-=_]{3,})/i', $line)) {
                continue;
            }
            if (self::looksLikeError($line)) {
                continue;
            }
            if (preg_match('/^(?:f\/s\/p|onuindex|serial\b|port\s+onu|onu\s+id\s+sn)/i', $line)) {
                continue;
            }

            $serial = self::extractSerial($line);
            if ($serial === null) {
                continue;
            }

            [$port, $onuId] = self::extractPortAndId($line);
            $isOnline = self::extractStatus($line);

            if ($port === null && $onuId === null && $isOnline === null) {
                continue;
            }

            if (!isset($rows[$serial])) {
                $rows[$serial] = [
                    'serial' => $serial,
                    'pon_port' => $port,
                    'onu_id' => $onuId,
                    'is_online' => $isOnline,
                    'rx_power' => self::extractRxPower($line),
                    'raw' => $line,
                ];
            }
        }

        return array_values($rows);
    }

    protected static function extractSerial(string $line): ?string
    {
        // Explicit serial first: "S/N: HWTC1234" / "serial=4857544311223344"
        if (preg_match('/\b(?:s\/n|serial)\s*[:=]?\s*([A-Za-z0-9]{8,24})\b/i', $line, $m)) {
            return $m[1];
        }

        // Vendor-prefixed ONU serials (Huawei, ZTE, Fiberhome, Alcatel…)
        if (preg_match('/\b((?:HWTC|ZTEG|ZTEC|FXPN|FXPH|ALCL|SNCM)[0-9A-Za-z]{4,})\b/', $line, $m)) {
            return $m[1];
        }

        // Generic: first 8–20 char token mixing letters and digits
        preg_match_all('/\b([A-Za-z0-9]{8,20})\b/', $line, $matches, PREG_SET_ORDER);
        foreach ($matches as $m) {
            $token = $m[1];

            if (ctype_digit($token)) {
                // Long digit runs are typically hex-encoded serials (e.g. HWTC in ASCII-hex).
                if (strlen($token) >= 12) {
                    return $token;
                }
                continue;
            }

            if (!preg_match('/\d/', $token) || !preg_match('/[A-Za-z]/', $token)) {
                continue;
            }

            if (preg_match('/^(?:online|offline|gpon|epon|ethernet|registered|deregistered|autodetect|adminstate|matchstate|operstate|service|enable|disable|active|inactive|present|absent|working|guard|serial|number|unknown|valid|invalid|normal|fault|config|running|version|health|status)$/i', $token)) {
                continue;
            }

            return $token;
        }

        return null;
    }

    /** @return array{0: ?string, 1: ?int} */
    protected static function extractPortAndId(string $line): array
    {
        // "GPON/1/1/1:1" — port with ONU id after a colon
        if (preg_match('/\b(?:gpon|epon|pon)?\/?\s*(\d+)\/(\d+)\/(\d+):(\d+)\b/i', $line, $m)) {
            return [$m[1].'/'.$m[2].'/'.$m[3], (int) $m[4]];
        }

        // "EPON/0/1:1" — two-segment slot/port with ONU id after a colon (EPON style)
        if (preg_match('/\b(?:gpon|epon|pon)?\/?\s*(\d+)\/(\d+):(\d+)\b/i', $line, $m)) {
            return [$m[1].'/'.$m[2], (int) $m[3]];
        }

        // " 0/1/1   1  HWTC…" — port followed by an id column
        if (preg_match('/\b(?:gpon|epon|pon)?\/?\s*(\d+)\/(\d+)\/(\d+)\b/i', $line, $m)) {
            $port = $m[1].'/'.$m[2].'/'.$m[3];
            $onuId = null;

            if (preg_match('/'.preg_quote($port, '/').'\s+(\d+)\b/', $line, $m2)) {
                $onuId = (int) $m2[1];
            } elseif (preg_match('/\b(?:onu|ont)(?:\s*(?:id|#))?\s*[:#=]\s*(\d+)\b/i', $line, $m2)) {
                $onuId = (int) $m2[1];
            }

            return [$port, $onuId];
        }

        // Two-segment ports: "pon0/1" / "onu 1/2"
        if (preg_match('/\b(?:pon|onu|ont)[\s_-]*(\d+)\/(\d+)\b/i', $line, $m)) {
            return [$m[1].'/'.$m[2], null];
        }

        return [null, null];
    }

    protected static function extractStatus(string $line): ?bool
    {
        if (preg_match('/\b(?:off[\s-]?line|deregistered|dereg|los|lof|loss|dying[\s-]?gasp|disabled|not\s+in\s+use|shutdown|down)\b/i', $line)) {
            return false;
        }

        if (preg_match('/\b(?:online|in\s+service|active|registered|autodetect|auto[\s-]?detect|working|service\s+up|link\s+up)\b/i', $line)) {
            return true;
        }

        return null;
    }

    protected static function extractRxPower(string $line): ?float
    {
        if (preg_match('/\brx[^-\d]{0,12}(-?\d+\.\d+)/i', $line, $m)) {
            return (float) $m[1];
        }

        if (preg_match('/(-?\d+\.\d+)\s*dBm/i', $line, $m)) {
            return (float) $m[1];
        }

        return null;
    }

    protected function upsert(OltDevice $olt, array $row): void
    {
        $onu = OnuDevice::where('serial_number', $row['serial'])->first();

        $data = [
            'olt_id' => $olt->id,
            'serial_number' => $row['serial'],
            'status_data' => [
                'source' => 'telnet',
                'synced_at' => now()->toIso8601String(),
                'raw' => $row['raw'],
            ],
        ];

        if ($row['pon_port'] !== null) {
            $data['pon_port'] = $row['pon_port'];
        }
        if ($row['onu_id'] !== null) {
            $data['onu_id'] = (string) $row['onu_id'];
        }
        if ($row['rx_power'] !== null) {
            $data['rx_power'] = $row['rx_power'];
        }
        if ($row['is_online'] !== null) {
            $data['is_online'] = $row['is_online'];
            if ($row['is_online'] === true) {
                $data['last_online_at'] = now();
            }
        }

        if ($onu === null) {
            // NOT NULL columns the parse may not have produced.
            $data['pon_port'] ??= 'unknown';
            $data['onu_id'] ??= '-';
            $data['is_online'] ??= false;

            OnuDevice::create($data);

            return;
        }

        $onu->fill($data)->save();
    }

    protected function safeClose(): void
    {
        try {
            $this->telnet->close();
        } catch (\Throwable) {
            // ignore — connection may already be gone
        }
    }
}
