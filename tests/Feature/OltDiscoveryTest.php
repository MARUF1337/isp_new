<?php

namespace Tests\Feature;

use App\Models\OltDevice;
use App\Models\OnuDevice;
use App\Models\Setting;
use App\Models\User;
use App\Services\Olt\OltConnectionException;
use App\Services\Olt\OltDiscoveryService;
use App\Services\Olt\TelnetClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

/**
 * ONU re-check (sync): Telnet CLI discovery with brand auto-detect —
 * connects, parses the ONU table and upserts rows into onu_devices.
 */
class OltDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    protected const HUAWEI_OUTPUT = <<<'OUT'
------------------------------------------------------------
  F/S/P   ONT ID  SN              Type       State
------------------------------------------------------------
  0/1/1   1       HWTC1a2b3c4d    HG8546M    Online
  0/1/1   2       HWTC5e6f7a8b    HG8245Q    Offline
  0/1/2   1       HWTC9b8c7d6e    HG8546M    Online
------------------------------------------------------------
OUT;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::set('app.installed', true);
        $this->actingAs(User::factory()->create());
    }

    protected function olt(array $attributes = []): OltDevice
    {
        return OltDevice::create(array_merge([
            'name' => 'OLT-1',
            'host' => '10.10.10.5',
            'connection_protocol' => 'telnet',
            'snmp_port' => 161,
            'snmp_version' => '2c',
            'web_protocol' => 'http',
            'telnet_port' => 7800,
            'telnet_username' => 'admin',
            'telnet_password' => 'secret123',
        ], $attributes));
    }

    /**
     * Fake TelnetClient: canned replies keyed by command substring,
     * '% Unrecognized command' for everything else.
     *
     * @param  array<string, string>  $responses
     */
    protected function fakeTelnet(array $responses): TelnetClient
    {
        $mock = $this->mock(TelnetClient::class);
        $mock->shouldReceive('connect');
        $mock->shouldReceive('login');
        $mock->shouldReceive('close');
        $mock->shouldReceive('lastPrompt')->andReturn('#');
        $mock->shouldReceive('exec')->andReturnUsing(function (string $command) use ($responses) {
            foreach ($responses as $needle => $reply) {
                if (stripos($command, $needle) !== false) {
                    return $reply;
                }
            }

            return '% Unrecognized command';
        });

        return $mock;
    }

    public function test_sync_detects_brand_and_upserts_discovered_onus(): void
    {
        $olt = $this->olt();
        $this->fakeTelnet([
            'version' => "Huawei Versatile Routing Platform Software\r\nMA5683T V8R12C10",
            'ont info' => self::HUAWEI_OUTPUT,
        ]);

        $result = app(OltDiscoveryService::class)->sync($olt);

        $this->assertTrue($result['ok']);
        $this->assertSame('huawei', $result['brand']);
        $this->assertSame(3, $result['found']);
        $this->assertSame(2, $result['online']);
        $this->assertSame(1, $result['offline']);
        $this->assertSame(0, $result['unknown']);
        $this->assertStringContainsString('3 ONUs found', $result['message']);

        $online = OnuDevice::where('serial_number', 'HWTC1a2b3c4d')->firstOrFail();
        $this->assertSame('0/1/1', $online->pon_port);
        $this->assertSame('1', $online->onu_id);
        $this->assertTrue($online->is_online);
        $this->assertNotNull($online->last_online_at);
        $this->assertSame('telnet', $online->status_data['source']);
        $this->assertSame($olt->id, $online->olt_id);

        $offline = OnuDevice::where('serial_number', 'HWTC5e6f7a8b')->firstOrFail();
        $this->assertSame('2', $offline->onu_id);
        $this->assertFalse($offline->is_online);

        $olt->refresh();
        $this->assertTrue($olt->is_online);
        $this->assertNotNull($olt->last_connected_at);
    }

    public function test_sync_updates_known_onus_and_marks_missing_ones_offline(): void
    {
        $olt = $this->olt();

        // Known ONU with stale data — must be refreshed by the sync.
        OnuDevice::create([
            'olt_id' => $olt->id, 'serial_number' => 'HWTC1a2b3c4d',
            'pon_port' => '9/9/9', 'onu_id' => '5', 'is_online' => false,
        ]);
        // ONU no longer present on the OLT — must go offline.
        OnuDevice::create([
            'olt_id' => $olt->id, 'serial_number' => 'HWTCgone12345',
            'pon_port' => '0/3/1', 'onu_id' => '1', 'is_online' => true,
        ]);

        $this->fakeTelnet([
            'version' => "Huawei Versatile Routing Platform Software\r\nMA5683T V8R12C10",
            'ont info' => self::HUAWEI_OUTPUT,
        ]);

        $result = app(OltDiscoveryService::class)->sync($olt);
        $this->assertTrue($result['ok']);

        $refreshed = OnuDevice::where('serial_number', 'HWTC1a2b3c4d')->firstOrFail();
        $this->assertSame('0/1/1', $refreshed->pon_port);
        $this->assertSame('1', $refreshed->onu_id);
        $this->assertTrue($refreshed->is_online);

        $this->assertFalse(OnuDevice::where('serial_number', 'HWTCgone12345')->firstOrFail()->is_online);
        $this->assertSame(4, OnuDevice::where('olt_id', $olt->id)->count());
    }

    public function test_sync_refuses_without_telnet_credentials(): void
    {
        $olt = $this->olt(['telnet_username' => null, 'telnet_password' => null]);

        $this->mock(TelnetClient::class, function ($mock): void {
            $mock->shouldNotReceive('connect');
        });

        $result = app(OltDiscoveryService::class)->sync($olt);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('Telnet credentials', $result['message']);
        $this->assertSame(0, $result['found']);
    }

    public function test_sync_returns_error_when_the_olt_is_unreachable(): void
    {
        $olt = $this->olt();

        $this->mock(TelnetClient::class, function ($mock): void {
            $mock->shouldReceive('connect')->andThrow(new OltConnectionException('could not reach 10.10.10.5:7800 — timeout'));
            $mock->shouldNotReceive('login');
        });

        $result = app(OltDiscoveryService::class)->sync($olt);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('Telnet connection failed', $result['message']);
        $this->assertStringContainsString('timeout', $result['message']);
    }

    public function test_sync_reports_unparseable_output_with_a_preview(): void
    {
        $olt = $this->olt();

        $this->fakeTelnet(['version' => 'Generic Fiber Switch Software v2.1']);

        $result = app(OltDiscoveryService::class)->sync($olt);

        $this->assertTrue($result['ok']);
        $this->assertSame(0, $result['found']);
        $this->assertStringContainsString('no ONUs could be parsed', $result['message']);
        $this->assertStringContainsString('Unrecognized', $result['raw']);
    }

    public function test_sync_zero_result_preview_carries_version_and_help_probe(): void
    {
        $olt = $this->olt(['pon_type' => 'epon']);

        // Every discovery command is unknown (like the real AV-OLT firmware),
        // but `show ?` reveals what this CLI actually supports.
        $this->fakeTelnet([
            'version' => 'Firmware Version AV-OLT-XE08-L3_I_V3.5.6AVS_Rel',
            'show ?' => "show epon\nshow system\nshow version",
        ]);

        $result = app(OltDiscoveryService::class)->sync($olt);

        $this->assertTrue($result['ok']);
        $this->assertSame(0, $result['found']);

        // Version banner + help output are in the preview so the right
        // discovery command can be picked without SSH-ing into the device.
        $this->assertStringContainsString('[version]', $result['raw']);
        $this->assertStringContainsString('AV-OLT-XE08-L3', $result['raw']);
        $this->assertStringContainsString('[help — commands this CLI supports]', $result['raw']);
        $this->assertStringContainsString('$ show ?', $result['raw']);
        $this->assertStringContainsString("show epon\nshow system", $result['raw']);
    }

    public function test_parse_rows_handles_zte_and_generic_formats(): void
    {
        $zte = <<<'OUT'
OnuIndex AdminState  State       MatchState  SN
GPON/1/1/1:1  Enable  Online      Match       HWTC11223344
GPON/1/1/1:2  Enable  Offline     Match       HWTC55667788
OUT;
        $rows = OltDiscoveryService::parseRows($zte);

        $this->assertCount(2, $rows);
        $this->assertSame('HWTC11223344', $rows[0]['serial']);
        $this->assertSame('1/1/1', $rows[0]['pon_port']);
        $this->assertSame(1, $rows[0]['onu_id']);
        $this->assertTrue($rows[0]['is_online']);
        $this->assertFalse($rows[1]['is_online']);

        $generic = 'ONU 1/2/3 serial=4857544311223344 rx=-19.83 dBm status=online distance=2500m';
        $rows = OltDiscoveryService::parseRows($generic);

        $this->assertCount(1, $rows);
        $this->assertSame('4857544311223344', $rows[0]['serial']);
        $this->assertSame('1/2/3', $rows[0]['pon_port']);
        $this->assertTrue($rows[0]['is_online']);
        $this->assertSame(-19.83, $rows[0]['rx_power']);

        // Garbage / error output must not produce rows.
        $this->assertSame([], OltDiscoveryService::parseRows("% Unrecognized command\r\nBad input\r\nVersion 1.0"));
    }

    public function test_sync_detects_aveis_brand_and_parses_onu_prefix_format(): void
    {
        $olt = $this->olt();

        // Aveis uses lowercase 'onu-info' and 'onu-version' commands, and the
        // ONU list has lowercase ONU/ prefix (not GPON/EPON/).
        $this->fakeTelnet([
            'version' => 'AVEIS GEPON OLT Software V3.5',
            'show onu-info' => <<<'OUT'
OnuIndex AdminState  State       MatchState  SN
ONU/1/1:1  Enable  Online      Match       HWTCaabbcc01
ONU/1/1:2  Enable  Offline     Match       HWTCaabbcc02
ONU/2/1:1  Enable  Online      Match       HWTCaabbcc03
OUT,
        ]);

        $result = app(OltDiscoveryService::class)->sync($olt);

        $this->assertTrue($result['ok']);
        $this->assertSame('aveis', $result['brand']);
        $this->assertSame(3, $result['found']);
        $this->assertSame(2, $result['online']);
        $this->assertSame(1, $result['offline']);

        $this->assertStringContainsString('$ show onu-info', $result['raw']);

        $onu = OnuDevice::where('serial_number', 'HWTCaabbcc01')->firstOrFail();
        $this->assertSame('1/1', $onu->pon_port);
        $this->assertSame('1', $onu->onu_id);

        $offline = OnuDevice::where('serial_number', 'HWTCaabbcc02')->firstOrFail();
        $this->assertSame('1/1', $offline->pon_port);
        $this->assertFalse($offline->is_online);

        $this->assertSame('2/1', OnuDevice::where('serial_number', 'HWTCaabbcc03')->firstOrFail()->pon_port);
    }

    public function test_sync_uses_epon_commands_when_pon_type_is_epon(): void
    {
        $olt = $this->olt(['pon_type' => 'epon']);

        // Only an 'epon onu' reply is canned — GPON commands would all fall
        // through to '% Unrecognized command', so found > 0 proves the
        // PON Type selector drove the command choice.
        $this->fakeTelnet([
            'version' => "VSOL V1600G EPON OLT Software V2.0",
            'epon onu' => <<<'OUT'
OnuIndex AdminState  State       MatchState  SN
EPON/0/1:1  Enable  Online      Match       HWTCaabbcc01
EPON/0/1:2  Enable  Offline     Match       HWTCaabbcc02
EPON/0/2:1  Enable  Online      Match       HWTCaabbcc03
OUT,
        ]);

        $result = app(OltDiscoveryService::class)->sync($olt);

        $this->assertTrue($result['ok']);
        $this->assertSame('vsol', $result['brand']);
        $this->assertSame(3, $result['found']);
        $this->assertSame(2, $result['online']);
        $this->assertSame(1, $result['offline']);

        $onu = OnuDevice::where('serial_number', 'HWTCaabbcc01')->firstOrFail();
        $this->assertSame('0/1', $onu->pon_port); // two-segment EPON port
        $this->assertSame('1', $onu->onu_id);
        $this->assertTrue($onu->is_online);

        $this->assertSame('0/2', OnuDevice::where('serial_number', 'HWTCaabbcc03')->firstOrFail()->pon_port);
        $this->assertFalse(OnuDevice::where('serial_number', 'HWTCaabbcc02')->firstOrFail()->is_online);
    }

    public function test_sync_falls_back_to_index_rows_when_cli_output_has_no_serials(): void
    {
        $olt = $this->olt();

        // VSOL-style list output: only index + state, no SN column.
        $this->fakeTelnet([
            'version' => 'VSOL V1600D8 GPON OLT Software',
            'show onu' => <<<'OUT'
OnuIndex AdminState  State       MatchState
GPON/1/1:1  Enable  Online      Match
GPON/1/1:2  Enable  Offline     Match
GPON/1/2:1  Enable  Online      Match
OUT,
        ]);

        $result = app(OltDiscoveryService::class)->sync($olt);

        $this->assertTrue($result['ok']);
        $this->assertSame('vsol', $result['brand']);
        $this->assertSame(3, $result['found']);
        $this->assertStringContainsString('index-only', $result['message']);

        $onu = OnuDevice::where('serial_number', 'PSEUDO:GPON/1/1:1')->firstOrFail();
        $this->assertSame('1/1', $onu->pon_port);
        $this->assertSame('1', $onu->onu_id);
        $this->assertTrue($onu->is_online);

        $this->assertSame('1/2', OnuDevice::where('serial_number', 'PSEUDO:GPON/1/2:1')->firstOrFail()->pon_port);
        $this->assertFalse(OnuDevice::where('serial_number', 'PSEUDO:GPON/1/1:2')->firstOrFail()->is_online);
    }

    public function test_sync_converts_index_rows_to_real_serials_when_a_command_provides_them(): void
    {
        $olt = $this->olt();
        $mode = 'index';

        $mock = $this->mock(TelnetClient::class);
        $mock->shouldReceive('connect');
        $mock->shouldReceive('login');
        $mock->shouldReceive('close');
        $mock->shouldReceive('lastPrompt')->andReturn('#');
        $mock->shouldReceive('exec')->andReturnUsing(function (string $command) use (&$mode): string {
            if (stripos($command, 'version') !== false) {
                return 'VSOL V1600D8 GPON OLT Software';
            }
            if (stripos($command, 'show onu') !== false) {
                return $mode === 'index'
                    ? "GPON/1/1:1  Enable  Online      Match\nGPON/1/1:2  Enable  Offline     Match"
                    : "GPON/1/1:1  Enable  Online      Match  HWTC11223344\nGPON/1/1:2  Enable  Offline     Match  HWTC55667788";
            }

            return '% Unrecognized command';
        });

        $service = app(OltDiscoveryService::class);

        $service->sync($olt);
        $this->assertSame(2, OnuDevice::where('olt_id', $olt->id)->count());
        $this->assertNotNull(OnuDevice::where('serial_number', 'PSEUDO:GPON/1/1:1')->first());

        // A richer command starts returning serials → rows are adopted, not duplicated.
        $mode = 'real';
        $service->sync($olt);

        $this->assertSame(2, OnuDevice::where('olt_id', $olt->id)->count());
        $this->assertNull(OnuDevice::where('serial_number', 'PSEUDO:GPON/1/1:1')->first());

        $real = OnuDevice::where('serial_number', 'HWTC11223344')->firstOrFail();
        $this->assertSame('1/1', $real->pon_port);
        $this->assertSame('1', $real->onu_id);
        $this->assertTrue($real->is_online);
    }

    public function test_sync_hints_at_a_password_prompt_when_the_cli_is_stuck(): void
    {
        $olt = $this->olt();

        $mock = $this->mock(TelnetClient::class);
        $mock->shouldReceive('connect');
        $mock->shouldReceive('login');
        $mock->shouldReceive('close');
        $mock->shouldReceive('lastPrompt')->andReturn('>');
        $mock->shouldReceive('exec')->andReturnUsing(fn (): string => 'Password:');

        $result = app(OltDiscoveryService::class)->sync($olt);

        $this->assertTrue($result['ok']);
        $this->assertSame(0, $result['found']);
        $this->assertStringContainsString('no ONUs could be parsed', $result['message']);
        $this->assertStringContainsString('password prompt', $result['message']);
    }

    public function test_sync_surfaces_connection_loss_during_commands(): void
    {
        $olt = $this->olt();

        $this->mock(TelnetClient::class, function ($mock): void {
            $mock->shouldReceive('connect');
            $mock->shouldReceive('login');
            $mock->shouldReceive('close');
            $mock->shouldReceive('lastPrompt')->andReturn('#');
            $mock->shouldReceive('exec')->andThrow(new OltConnectionException('connection closed by device'));
        });

        $result = app(OltDiscoveryService::class)->sync($olt);

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('connection closed by device', $result['message']);
        $this->assertNull($olt->fresh()->last_connected_at);
    }

    public function test_sync_pulls_rx_and_tx_power_from_optical_commands(): void
    {
        $olt = $this->olt();

        $this->fakeTelnet([
            'version' => 'VSOL V1600D8 GPON OLT Software',
            'show onu' => <<<'OUT'
OnuIndex AdminState  State       MatchState
GPON/1/1:1  Enable  Online      Match
GPON/1/1:2  Enable  Offline     Match
OUT,
            'gpon onu optical' => <<<'OUT'
OnuIndex Rx Power  Tx Power
GPON/1/1:1  Rx: -19.83 dBm  Tx: 2.15 dBm
GPON/1/1:2  Rx: -24.10 dBm  Tx: 1.80 dBm
OUT,
        ]);

        $result = app(OltDiscoveryService::class)->sync($olt);

        $this->assertTrue($result['ok']);
        $this->assertSame(2, $result['found']);
        $this->assertStringContainsString('[optical]', $result['raw']);

        $onu = OnuDevice::where('serial_number', 'PSEUDO:GPON/1/1:1')->firstOrFail();
        $this->assertEqualsWithDelta(-19.83, (float) $onu->rx_power, 0.01);
        $this->assertEqualsWithDelta(2.15, (float) $onu->tx_power, 0.01);

        $offline = OnuDevice::where('serial_number', 'PSEUDO:GPON/1/1:2')->firstOrFail();
        $this->assertEqualsWithDelta(-24.10, (float) $offline->rx_power, 0.01);
        $this->assertFalse($offline->is_online);
    }

    public function test_parse_power_rows_extracts_rx_and_tx(): void
    {
        $rows = OltDiscoveryService::parsePowerRows(<<<'OUT'
OnuIndex Rx Power Tx Power
GPON/1/1:1  Rx: -19.83 dBm  Tx: 2.15 dBm
GPON/1/1:2  -24.10 dBm
GPON/1/1:3  Tx: 3.00 dBm
OUT);

        $this->assertCount(3, $rows);

        $this->assertNull($rows[0]['serial']);
        $this->assertSame('1/1', $rows[0]['pon_port']);
        $this->assertSame(1, $rows[0]['onu_id']);
        $this->assertSame(-19.83, $rows[0]['rx_power']);
        $this->assertSame(2.15, $rows[0]['tx_power']);

        // Unlabelled single dBm → rx only
        $this->assertSame(-24.10, $rows[1]['rx_power']);
        $this->assertNull($rows[1]['tx_power']);

        // TX-only line must not leak into rx_power
        $this->assertNull($rows[2]['rx_power']);
        $this->assertSame(3.00, $rows[2]['tx_power']);

        // Lines without any power reading produce nothing
        $this->assertSame([], OltDiscoveryService::parsePowerRows("GPON/1/1:4  Enable  Online  Match"));
    }

    /**
     * Context-tracking fake for the VSOL EPON optical process: records every
     * "interface epon …" / "show onu … ctc opm_diag" step in $log and answers
     * each opm_diag from a per-ONU power map keyed "port:id" => [rx, tx].
     *
     * @param  array<string, array{0: float, 1: float}>  $power
     * @param  list<string>  $log
     */
    protected function eponOpticalTelnet(string $listOutput, array $power, ?array &$log = null): TelnetClient
    {
        $mock = $this->mock(TelnetClient::class);
        $mock->shouldReceive('connect');
        $mock->shouldReceive('login');
        $mock->shouldReceive('close');
        $mock->shouldReceive('lastPrompt')->andReturn('#');

        $port = null;
        $log = [];

        $mock->shouldReceive('exec')->andReturnUsing(function (string $command) use (&$port, &$log, $listOutput, $power): string {
            if (stripos($command, 'version') !== false) {
                return 'VSOL V1600G EPON OLT Software V2.0';
            }
            if (str_starts_with($command, 'show epon onu')) {
                return $listOutput;
            }
            if (str_starts_with($command, 'interface epon ')) {
                $port = trim(substr($command, strlen('interface epon ')));
                $log[] = 'interface '.$port;

                return "Now in interface view: epon {$port}";
            }
            if (preg_match('/show onu (\d+) ctc opm_diag/', $command, $m)) {
                $log[] = $port.':'.$m[1];
                [$rx, $tx] = $power[$port.':'.$m[1]] ?? [null, null];

                return sprintf(
                    "ONU %s CTC OPM diagnostics\n  Rx Optical Power: %s dBm\n  Tx Optical Power: %s dBm",
                    $m[1],
                    $rx ?? 'N/A',
                    $tx ?? 'N/A'
                );
            }

            return '% Unrecognized command';
        });

        return $mock;
    }

    public function test_sync_epON_reads_rx_power_via_interface_and_ctc_opm_diag(): void
    {
        $olt = $this->olt(['pon_type' => 'epon']);

        $list = <<<'OUT'
OnuIndex AdminState  State       MatchState  SN
EPON/0/1:1  Enable  Online      Match       HWTCaabbcc01
EPON/0/1:2  Enable  Offline     Match       HWTCaabbcc02
EPON/0/2:1  Enable  Online      Match       HWTCaabbcc03
OUT;

        $log = [];
        $this->eponOpticalTelnet($list, [
            '0/1:1' => [-19.83, 2.15],
            '0/1:2' => [-24.10, 1.80],
            '0/2:1' => [-21.55, 2.02],
        ], $log);

        $result = app(OltDiscoveryService::class)->sync($olt);

        $this->assertTrue($result['ok']);
        $this->assertSame(3, $result['found']);
        $this->assertStringContainsString('Rx/Tx read from 3 ONU(s)', $result['message']);

        // The documented VSOL process ran: enter each PON interface, then
        // query each ONU inside it.
        $this->assertSame([
            'interface 0/1', '0/1:1', '0/1:2',
            'interface 0/2', '0/2:1',
        ], $log);

        $this->assertStringContainsString('interface epon 0/1', $result['raw']);
        $this->assertStringContainsString('show onu 1 ctc opm_diag', $result['raw']);
        $this->assertStringContainsString('[optical]', $result['raw']);

        $onu = OnuDevice::where('serial_number', 'HWTCaabbcc01')->firstOrFail();
        $this->assertEqualsWithDelta(-19.83, (float) $onu->rx_power, 0.01);
        $this->assertEqualsWithDelta(2.15, (float) $onu->tx_power, 0.01);

        $offline = OnuDevice::where('serial_number', 'HWTCaabbcc02')->firstOrFail();
        $this->assertEqualsWithDelta(-24.10, (float) $offline->rx_power, 0.01);
        $this->assertFalse($offline->is_online);

        $this->assertEqualsWithDelta(-21.55, (float) OnuDevice::where('serial_number', 'HWTCaabbcc03')->firstOrFail()->rx_power, 0.01);
    }

    public function test_sync_epON_queries_onus_without_a_reading_first(): void
    {
        $olt = $this->olt(['pon_type' => 'epon']);

        $list = <<<'OUT'
OnuIndex AdminState  State       MatchState  SN
EPON/0/1:1  Enable  Online      Match       HWTCaabbcc01
EPON/0/1:2  Enable  Offline     Match       HWTCaabbcc02
EPON/0/2:1  Enable  Online      Match       HWTCaabbcc03
OUT;

        // One ONU already has a reading → it must be queried last so the
        // batch fills the ONUs that are still blind.
        OnuDevice::create([
            'olt_id' => $olt->id,
            'serial_number' => 'HWTCaabbcc01',
            'pon_port' => '0/1',
            'onu_id' => '1',
            'is_online' => true,
            'rx_power' => -20.00,
        ]);

        $log = [];
        $this->eponOpticalTelnet($list, [
            '0/1:1' => [-19.83, 2.15],
            '0/1:2' => [-24.10, 1.80],
            '0/2:1' => [-21.55, 2.02],
        ], $log);

        $result = app(OltDiscoveryService::class)->sync($olt);

        $this->assertTrue($result['ok']);
        $this->assertSame([
            'interface 0/1', '0/1:2', '0/1:1',
            'interface 0/2', '0/2:1',
        ], $log);

        // Refreshed with the fresh reading anyway
        $this->assertEqualsWithDelta(-19.83, (float) OnuDevice::where('serial_number', 'HWTCaabbcc01')->firstOrFail()->rx_power, 0.01);
    }

    public function test_parse_power_text_reads_ctc_opm_diag_output(): void
    {
        [$rx, $tx] = OltDiscoveryService::parsePowerText(<<<'OUT'
ONU 52 CTC OPM diagnostics
  Rx Optical Power: -19.83 dBm
  Tx Optical Power: 2.15 dBm
OUT);

        $this->assertSame(-19.83, $rx);
        $this->assertSame(2.15, $tx);

        // Both readings on one line (some firmwares join them)
        [$rx, $tx] = OltDiscoveryService::parsePowerText('Rx Optical Power: -19.83 dBm, Tx Optical Power: 2.15 dBm');
        $this->assertSame(-19.83, $rx);
        $this->assertSame(2.15, $tx);

        // TX-only output must not leak into rx
        [$rx, $tx] = OltDiscoveryService::parsePowerText('Tx Optical Power: 2.15 dBm');
        $this->assertNull($rx);
        $this->assertSame(2.15, $tx);

        // No readings at all
        $this->assertSame([null, null], OltDiscoveryService::parsePowerText('% Unrecognized command'));
    }

    public function test_sync_detects_aveis_brand_and_uses_its_command_set(): void
    {
        $olt = $this->olt();

        $this->fakeTelnet([
            'version' => 'AVEIS GEPON OLT Software V3.2',
            'show onu' => <<<'OUT'
OnuIndex AdminState  State       MatchState  SN
GPON/1/1:1  Enable  Online      Match       HWTCaabbcc01
GPON/1/1:2  Enable  Offline     Match       HWTCaabbcc02
OUT,
        ]);

        $result = app(OltDiscoveryService::class)->sync($olt);

        $this->assertTrue($result['ok']);
        $this->assertSame('aveis', $result['brand']);
        $this->assertSame(2, $result['found']);
        $this->assertSame(1, $result['online']);
        $this->assertSame(1, $result['offline']);
        $this->assertStringContainsString('$ show onu', $result['raw']);
        $this->assertStringContainsString('Brand: Aveis', $result['message']);

        $this->assertTrue(OnuDevice::where('serial_number', 'HWTCaabbcc01')->firstOrFail()->is_online);
        $this->assertFalse(OnuDevice::where('serial_number', 'HWTCaabbcc02')->firstOrFail()->is_online);
    }

    public function test_sync_aveis_epON_uses_the_epon_command_set(): void
    {
        $olt = $this->olt(['pon_type' => 'epon']);

        // Only an EPON command reply is canned — the GPON commands would all
        // fall through to '% Unrecognized command'.
        $this->fakeTelnet([
            'version' => 'AVEIS EPON OLT Software V1.0',
            'epon onu' => <<<'OUT'
OnuIndex AdminState  State       MatchState  SN
EPON/0/1:1  Enable  Online      Match       HWTCaabbcc01
OUT,
        ]);

        $result = app(OltDiscoveryService::class)->sync($olt);

        $this->assertTrue($result['ok']);
        $this->assertSame('aveis', $result['brand']);
        $this->assertSame(1, $result['found']);
        $this->assertSame('0/1', OnuDevice::where('serial_number', 'HWTCaabbcc01')->firstOrFail()->pon_port);
    }

    public function test_sync_route_stores_the_result_and_show_page_has_the_button(): void
    {
        $olt = $this->olt();

        $this->mock(OltDiscoveryService::class, function ($mock): void {
            $mock->shouldReceive('sync')->once()->andReturn([
                'ok' => true, 'brand' => 'huawei', 'found' => 3, 'online' => 2,
                'offline' => 1, 'unknown' => 0,
                'message' => 'Brand: Huawei · 3 ONUs found · 2 online · 1 offline · 0 unknown',
                'raw' => '',
            ]);
        });

        $this->post(route('admin.olt.sync-onus', $olt))
            ->assertStatus(302)
            ->assertSessionHas('sync_result');

        $this->withSession(['sync_result' => [
            'ok' => true, 'brand' => 'huawei', 'found' => 3, 'online' => 2,
            'offline' => 1, 'unknown' => 0,
            'message' => 'Brand: Huawei · 3 ONUs found · 2 online · 1 offline · 0 unknown',
            'raw' => 'F/S/P ONT ID SN',
        ]])
            ->get(route('admin.olt.show', $olt))
            ->assertOk()
            ->assertSee('Sync ONUs (re-check)')
            ->assertSee('3 ONUs found')
            ->assertSee('CLI output preview');
    }

    public function test_sync_onus_command_processes_enabled_olts(): void
    {
        $olt = $this->olt();

        $this->mock(OltDiscoveryService::class, function ($mock) use ($olt): void {
            $mock->shouldReceive('sync')->once()
                ->with(Mockery::on(fn ($candidate) => $candidate->id === $olt->id))
                ->andReturn([
                    'ok' => true, 'brand' => 'huawei', 'found' => 3, 'online' => 2,
                    'offline' => 1, 'unknown' => 0, 'message' => 'done', 'raw' => '',
                ]);
        });

        $this->artisan('minju:sync-onus', ['--olt' => $olt->id])->assertExitCode(0);
    }
}
