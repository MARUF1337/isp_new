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
        'vsol' => ['show onu', 'show gpon onu', 'show gpon onu-information', 'display onu'],
        'aveis' => [
            'show onu-info all', 'show onu-version all',
            'show onu', 'show gpon onu', 'show gpon onu-information', 'show epon onu',
            'display onu', 'display gpon onu', 'display epon onu',
            'display ont info', 'display ont auto-find all',
            'show onu all', 'show onu list', 'show onu brief',
            'show interface gpon onu', 'show interface epon onu',
        ],
        'cdata' => ['show onu', 'show gpon onu information', 'show gpon onu'],
        'bdcom' => ['show gpon onu', 'show onu'],
        'fiberhome' => ['show onu', 'display onu', 'show gpon onu'],
        'nokia' => ['display ont info', 'show onu'],
        'generic' => ['show onu', 'show gpon onu', 'display onu', 'display ont info', 'show gpon onu-state', 'display gpon onu-state', 'show gpon onu-information'],
    ];

    /**
     * Bulk optical-power commands (Rx/Tx dBm) tried after the list command
     * succeeds, so the ONU table can show real power readings.
     */
    protected const OPTICAL_COMMANDS = [
        'gpon' => ['show gpon onu optical', 'show onu optical', 'display ont optical-info', 'show gpon onu optical-power', 'display gpon onu optical', 'show optical-diag', 'show optical-rssi', 'optical-diag', 'optical-rssi'],
        'epon' => ['show epon onu optical', 'show onu optical', 'display epon onu optical-info', 'show epon onu optical-power', 'show optical-diag', 'show optical-rssi', 'optical-diag', 'optical-rssi'],
    ];

    /** Commands requiring a board/slot argument (tried after generic commands fail) */
    protected const OPTICAL_WITH_SLOT = ['show optical-diag', 'show optical-rssi', 'optical-diag', 'optical-rssi'];

    /** Max ONUs queried for `ctc opm_diag` in a single EPON sync run. */
    protected const EPON_OPTICAL_BATCH = 40;

    /**
     * EPON variants, used when the OLT's PON Type is set to EPON (VSOL and
     * friends expose different CLI tables for EPON vs GPON).
     */
    protected const EPON_COMMANDS = [
        'huawei' => ['display epon onu-info', 'display epon onu-state', 'display epon onu-information'],
        'zte' => ['show epon onu', 'show epon onu-state', 'show interface epon-onu'],
        'vsol' => ['show epon onu', 'show epon onu-information', 'display epon onu'],
        'aveis' => [
            'show onu-info all', 'show onu-version all',
            'show epon onu', 'show epon onu-information', 'show onu',
            'display epon onu', 'display onu',
            'show epon state', 'show epon onu-information',
            'show onu all', 'show onu list', 'show onu brief',
        ],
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
        'aveis' => ['aveis'],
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

            $versionText = $this->readVersion();
            $brand = self::detectBrand($versionText);
            $ponType = $olt->pon_type === 'epon' ? 'epon' : 'gpon';
            ['rows' => $rows, 'raw' => $raw, 'tried' => $tried] = $this->discover($brand, $ponType);

            $online = 0;
            $offline = 0;
            $unknown = 0;
            $indexOnly = false;
            $serials = [];

            foreach ($rows as $row) {
                $serials[] = $row['serial'];
                if (str_starts_with($row['serial'], 'PSEUDO:')) {
                    $indexOnly = true;
                }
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

                // Best-effort: optical power (bulk command on GPON,
                // per-ONU `ctc opm_diag` inside the PON interface on EPON).
                $opticalUpdated = 0;
                try {
                    ['raw' => $opticalRaw, 'updated' => $opticalUpdated] = $this->applyOpticalData($olt, $ponType);
                } catch (\Throwable $e) {
                    $opticalRaw = '[optical] failed: '.$e->getMessage();
                }
                if ($opticalRaw !== '') {
                    $raw = trim($raw."\n\n[optical]\n".$opticalRaw);
                }
            }

            $raw = mb_strlen($raw) > 4000 ? mb_substr($raw, 0, 4000)."\n… (truncated)" : $raw;

            // Nothing parsed → hand the operator everything needed to pick
            // the right commands: the version banner plus whatever `show ?`
            // says this firmware actually supports.
            if ($found === 0) {
                $raw = trim("[version]\n".trim($versionText)."\n\n".$raw);

                $help = $this->probeHelp();
                if ($help !== '') {
                    $raw = trim($raw."\n\n[help — commands this CLI supports]\n".$help);
                }

                $raw = mb_strlen($raw) > 6000 ? mb_substr($raw, 0, 6000)."\n… (truncated)" : $raw;
            }

            $olt->forceFill(['is_online' => true, 'last_connected_at' => now()])->save();

            if ($found === 0) {
                $message = 'Connected (brand: '.$brand.') but no ONUs could be parsed — tried '.$tried.' CLI command(s); see the preview below.';
                if (preg_match('/password\s*:/i', $raw)) {
                    $message .= ' The device is sitting at a password prompt — an enable password may be required.';
                }
            } else {
                $message = 'Brand: '.ucfirst($brand)." · {$found} ONUs found · {$online} online · {$offline} offline · {$unknown} unknown";
                if ($indexOnly) {
                    $message .= ' · index-only (no SN in CLI output)';
                }
                if ($opticalUpdated > 0) {
                    $message .= " · Rx/Tx read from {$opticalUpdated} ONU(s)";
                }
            }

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
     * The command set follows the OLT's PON Type (GPON vs EPON). When no
     * command carries serials, index-only rows are used as a fallback so the
     * ONU list still shows up (marked PSEUDO:… until a real SN appears).
     *
     * @return array{rows: list<array{serial: string, pon_port: ?string, onu_id: ?int, is_online: ?bool, rx_power: ?float, raw: string}>, raw: string, tried: int}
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

        $attempts = [];
        $pseudoRows = [];

        foreach ($commands as $command) {
            $out = $this->telnet->exec($command);
            $attempts[] = '$ '.$command."\n".trim($out);

            $rows = self::parseRows($out);
            if (count($rows) > 0) {
                return ['rows' => $rows, 'raw' => implode("\n\n", $attempts), 'tried' => count($attempts)];
            }

            if ($pseudoRows === []) {
                $pseudoRows = self::parseIndexRows($out);
            }
        }

        return [
            'rows' => $pseudoRows,
            'raw' => implode("\n\n", $attempts),
            'tried' => count($attempts),
        ];
    }

    /**
     * Fetch Rx/Tx optical power and write it onto the matching ONUs.
     * Best-effort: returns the raw CLI attempts for the preview plus the
     * number of ONUs updated, and never throws to the caller's caller
     * (sync() wraps this in its own try/catch).
     *
     * @return array{raw: string, updated: int}
     */
    protected function applyOpticalData(OltDevice $olt, string $ponType): array
    {
        $bulk = $this->applyBulkOptical($olt, $ponType);

        if ($bulk['updated'] > 0) {
            return $bulk;
        }

        // Try slot-specific optical commands for devices like Aveis
        $withSlot = $this->applyBulkOpticalWithSlot($olt);
        if ($withSlot['updated'] > 0) {
            return [
                'raw' => trim($bulk['raw']."\n\n".$withSlot['raw']),
                'updated' => $withSlot['updated'],
            ];
        }

        if ($ponType !== 'epon') {
            return $bulk;
        }

        // EPON fallback (VSOL-style): per-ONU optical diagnostics inside the
        // PON interface view — only when no bulk command produced readings:
        //   interface epon 0/1
        //   show onu 52 ctc opm_diag
        $perOnu = $this->applyEponOptical($olt);

        return [
            'raw' => trim($bulk['raw']."\n\n".$withSlot['raw']."\n\n".$perOnu['raw']),
            'updated' => $perOnu['updated'],
        ];
    }

    /**
     * Bulk `show … optical` commands (per PON type) → Rx/Tx onto matching
     * ONUs (by serial, falling back to PON port + ONU id).
     *
     * @return array{raw: string, updated: int}
     */
    protected function applyBulkOptical(OltDevice $olt, string $ponType): array
    {
        $attempts = [];
        $updated = 0;

        foreach (self::OPTICAL_COMMANDS[$ponType] as $command) {
            $out = $this->telnet->exec($command);
            $attempts[] = '$ '.$command."\n".trim($out);

            $powerRows = self::parsePowerRows($out);
            if ($powerRows === []) {
                continue;
            }

            foreach ($powerRows as $power) {
                $onu = null;

                if ($power['serial'] !== null) {
                    $onu = OnuDevice::where('olt_id', $olt->id)
                        ->where('serial_number', $power['serial'])
                        ->first();
                }

                if ($onu === null && $power['pon_port'] !== null && $power['onu_id'] !== null) {
                    $onu = OnuDevice::where('olt_id', $olt->id)
                        ->where('pon_port', $power['pon_port'])
                        ->where('onu_id', (string) $power['onu_id'])
                        ->first();
                }

                if ($onu === null) {
                    continue;
                }

                $update = [];
                if ($power['rx_power'] !== null) {
                    $update['rx_power'] = $power['rx_power'];
                }
                if ($power['tx_power'] !== null) {
                    $update['tx_power'] = $power['tx_power'];
                }

                if ($update !== []) {
                    $onu->fill($update)->save();
                    $updated++;
                }
            }

            break; // first optical command that produced readings wins
        }

        return ['raw' => implode("\n\n", $attempts), 'updated' => $updated];
    }

    /**
     * Per-ONU optical query for devices like Aveis that need
     * `show optical-rssi <pon_port> <onu_id>` for each ONU individually.
     *
     * @return array{raw: string, updated: int}
     */
    protected function applyBulkOpticalWithSlot(OltDevice $olt): array
    {
        $attempts = [];
        $updated = 0;

        // Get distinct PON ports from existing ONUs
        $ports = OnuDevice::where('olt_id', $olt->id)
            ->distinct()
            ->pluck('pon_port')
            ->filter()
            ->values();

        foreach ($ports as $port) {
            // Get ONUs on this port
            $onus = OnuDevice::where('olt_id', $olt->id)
                ->where('pon_port', $port)
                ->get();

            foreach ($onus as $onu) {
                $cmd = 'show optical-rssi '.$port.' '.$onu->onu_id;

                try {
                    $out = $this->telnet->exec($cmd);
                } catch (\Throwable $e) {
                    continue;
                }

                $attempts[] = '$ '.$cmd."\n".trim($out);
                $powerRows = self::parsePowerRows($out);

                foreach ($powerRows as $power) {
                    $update = [];
                    if ($power['rx_power'] !== null) {
                        $update['rx_power'] = $power['rx_power'];
                    }
                    if ($power['tx_power'] !== null) {
                        $update['tx_power'] = $power['tx_power'];
                    }

                    if ($update !== []) {
                        $onu->fill($update)->save();
                        $updated++;
                    }
                }
            }
        }

        return ['raw' => implode("\n\n", $attempts), 'updated' => $updated];
    }

    /** Find ONU by power row (serial or port/id) */
    protected function findOnuByPower(array $power, OltDevice $olt): ?OnuDevice
    {
        if ($power['serial'] !== null) {
            return OnuDevice::where('olt_id', $olt->id)
                ->where('serial_number', $power['serial'])
                ->first();
        }

        if ($power['pon_port'] !== null && $power['onu_id'] !== null) {
            return OnuDevice::where('olt_id', $olt->id)
                ->where('pon_port', $power['pon_port'])
                ->where('onu_id', (string) $power['onu_id'])
                ->first();
        }

        return null;
    }

    /**
     * VSOL EPON optical process: for every PON port enter
     * `interface epon 0/X` and query each ONU with
     * `show onu <id> ctc opm_diag`, saving Rx/Tx dBm onto the row.
     * Batched so one sync stays within request time — ONUs without a
     * reading are always picked first, so the next sync fills the rest.
     *
     * @return array{raw: string, updated: int}
     */
    protected function applyEponOptical(OltDevice $olt): array
    {
        $attempts = [];
        $updated = 0;

        // ONUs without a reading first (so batches fill the whole OLT over
        // successive syncs), then by port/id for stable grouping.
        $ports = OnuDevice::where('olt_id', $olt->id)
            ->orderByRaw('(rx_power IS NULL) DESC')
            ->orderBy('pon_port')
            ->orderBy('onu_id')
            ->get()
            ->filter(function (OnuDevice $onu): bool {
                $id = (string) $onu->onu_id;

                return $onu->pon_port !== null
                    && preg_match('/^\d+\/\d+$/', $onu->pon_port)
                    && ctype_digit($id);
            })
            ->take(self::EPON_OPTICAL_BATCH)
            ->groupBy('pon_port');

        foreach ($ports as $port => $onus) {
            try {
                $switch = 'interface epon '.$port;
                $attempts[] = '$ '.$switch."\n".trim($this->telnet->exec($switch));
            } catch (\Throwable $e) {
                $attempts[] = '[stopped] '.$e->getMessage();

                break;
            }

            foreach ($onus as $onu) {
                $command = 'show onu '.$onu->onu_id.' ctc opm_diag';

                try {
                    $out = $this->telnet->exec($command);
                } catch (\Throwable $e) {
                    $attempts[] = '[stopped] '.$e->getMessage();

                    break 2;
                }

                $attempts[] = '$ '.$command."\n".trim($out);

                [$rx, $tx] = self::parsePowerText($out);
                $update = [];
                if ($rx !== null) {
                    $update['rx_power'] = $rx;
                }
                if ($tx !== null) {
                    $update['tx_power'] = $tx;
                }

                if ($update !== []) {
                    $onu->fill($update)->save();
                    $updated++;
                }
            }
        }

        return ['raw' => implode("\n\n", $attempts), 'updated' => $updated];
    }

    /**
     * Ask the CLI what commands it supports (run only when nothing parsed):
     * `show ?` / `?` list the real sub-commands, which is how an unknown
     * firmware's discovery commands get identified from the sync preview.
     */
    protected function probeHelp(): string
    {
        $attempts = [];

        foreach (['show ?', '?', 'help'] as $command) {
            try {
                $text = $this->telnet->exec($command, 1.2, 6.0);
            } catch (\Throwable $e) {
                $attempts[] = '$ '.$command."\n[stopped] ".$e->getMessage();

                break;
            }

            $attempts[] = '$ '.$command."\n".trim($text);

            // A usable `show ?` already lists sub-commands — no need for more.
            if ($command === 'show ?' && trim($text) !== '' && !self::looksLikeError($text)) {
                break;
            }
        }

        return implode("\n\n", $attempts);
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
                    'tx_power' => self::extractTxPower($line),
                    'raw' => $line,
                ];
            }
        }

        return array_values($rows);
    }

    /**
     * Fallback for CLIs whose list output has no serial column (common on
     * cheap VSOL/clone OLTs): rows keyed by the ONU index, e.g.
     * "GPON/1/1:1 Enable Online Match". Serials become PSEUDO:index and are
     * replaced by the real SN as soon as a richer command provides it.
     *
     * @return list<array{serial: string, pon_port: ?string, onu_id: ?int, is_online: ?bool, rx_power: ?float, raw: string}>
     */
    public static function parseIndexRows(string $output): array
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

            if (! preg_match('/\b((?:(?:gpon|epon|pon|onu)\/?\s*)?\d+\/\d+(?:\/\d+)?(?::\d+)?)\b/i', $line, $m)) {
                continue;
            }

            [$port, $onuId] = self::extractPortAndId($line);
            $isOnline = self::extractStatus($line);

            // Index rows need at least a port and an explicit state.
            if ($port === null || $isOnline === null) {
                continue;
            }

            $index = strtoupper(str_replace(' ', '', $m[1]));
            $serial = 'PSEUDO:'.$index;
            if ($onuId !== null && ! str_ends_with($index, ':'.$onuId)) {
                // Include the id column so multiple ONUs on one port stay distinct
                // (e.g. "0/1/1 1" vs "0/1/1 2").
                $serial .= ':'.$onuId;
            }

            if (! isset($rows[$serial])) {
                $rows[$serial] = [
                    'serial' => $serial,
                    'pon_port' => $port,
                    'onu_id' => $onuId,
                    'is_online' => $isOnline,
                    'rx_power' => self::extractRxPower($line),
                    'tx_power' => self::extractTxPower($line),
                    'raw' => $line,
                ];
            }
        }

        return array_values($rows);
    }

    /**
     * Optical power readings from a bulk `show … optical` command: each line
     * carries an ONU index/serial plus Rx/Tx dBm values.
     *
     * @return list<array{serial: ?string, pon_port: ?string, onu_id: ?int, rx_power: ?float, tx_power: ?float}>
     */
    public static function parsePowerRows(string $output): array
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

            $rx = self::extractRxPower($line);
            $tx = self::extractTxPower($line);

            if ($rx === null && $tx === null) {
                continue;
            }

            $serial = self::extractSerial($line);
            [$port, $onuId] = self::extractPortAndId($line);

            if ($serial === null && $port === null) {
                continue;
            }

            $key = $serial ?? ($port.':'.$onuId);
            if (! isset($rows[$key])) {
                $rows[$key] = [
                    'serial' => $serial,
                    'pon_port' => $port,
                    'onu_id' => $onuId,
                    'rx_power' => $rx,
                    'tx_power' => $tx,
                ];
            }
        }

        return array_values($rows);
    }

    /**
     * Rx/Tx dBm from a single command's output (e.g. `show onu 52 ctc
     * opm_diag`), where the values are labelled lines with no ONU index.
     *
     * @return array{0: ?float, 1: ?float} [rx, tx]
     */
    public static function parsePowerText(string $text): array
    {
        $rx = null;
        $tx = null;

        foreach (preg_split('/\r?\n/', $text) ?: [] as $line) {
            if ($rx === null) {
                $rx = self::extractRxPower($line);
            }
            if ($tx === null) {
                $tx = self::extractTxPower($line);
            }
            if ($rx !== null && $tx !== null) {
                break;
            }
        }

        return [$rx, $tx];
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
        // Gap up to 30 chars so "Rx Optical Power: -19.83 dBm" matches.
        if (preg_match('/\brx[^-\d]{0,30}(-?\d+\.\d+)/i', $line, $m)) {
            return (float) $m[1];
        }

        // Unlabelled value — only trust it when the line has no TX label
        // (otherwise "Tx: 2.15 dBm" would leak into rx_power).
        if (! preg_match('/\btx\b/i', $line) && preg_match('/(-?\d+\.\d+)\s*dBm/i', $line, $m)) {
            return (float) $m[1];
        }

        return null;
    }

    protected static function extractTxPower(string $line): ?float
    {
        if (preg_match('/\btx[^-\d]{0,30}(-?\d+\.\d+)/i', $line, $m)) {
            return (float) $m[1];
        }

        return null;
    }

    protected function upsert(OltDevice $olt, array $row): void
    {
        $onu = OnuDevice::where('serial_number', $row['serial'])->first();

        // A real SN for an ONU we only knew by index (PSEUDO:…) → adopt it
        // instead of creating a duplicate row.
        if ($onu === null
            && ! str_starts_with($row['serial'], 'PSEUDO:')
            && $row['pon_port'] !== null
            && $row['onu_id'] !== null) {
            $onu = OnuDevice::where('olt_id', $olt->id)
                ->where('pon_port', $row['pon_port'])
                ->where('onu_id', (string) $row['onu_id'])
                ->where('serial_number', 'like', 'PSEUDO:%')
                ->first();
        }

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
        if (($row['tx_power'] ?? null) !== null) {
            $data['tx_power'] = $row['tx_power'];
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
