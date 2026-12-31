<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\OnuDevice;
use App\Models\OltDevice;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OltController extends Controller
{
    public function index()
    {
        return view('admin.olt.index', [
            'olts' => OltDevice::with('zone')->withCount('onus')->orderBy('name')->paginate(20),
            'zones' => Zone::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.olt.create', [
            'zones' => Zone::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        foreach (['snmp_port', 'snmp_community', 'snmp_version', 'web_port', 'telnet_port', 'pon_type'] as $optionalSetting) {
            if (blank($data[$optionalSetting] ?? null)) {
                unset($data[$optionalSetting]);
            }
        }
        OltDevice::create($data);

        return redirect()->route('admin.olt.index')->with('success', 'OLT device added.');
    }

    public function show(OltDevice $olt)
    {
        $onus = $olt->onus()->with('customer')->orderBy('pon_port')->paginate(25);
        $this->attachCustomersBySerial($onus->getCollection());

        return view('admin.olt.show', [
            'olt' => $olt->load('zone')->loadCount('onus'),
            'onus' => $onus,
        ]);
    }

    public function edit(OltDevice $olt)
    {
        return view('admin.olt.edit', [
            'olt' => $olt,
            'zones' => Zone::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, OltDevice $olt)
    {
        $data = $this->validated($request, $olt);
        foreach (['snmp_port', 'snmp_community', 'snmp_version', 'web_port', 'telnet_port', 'web_password', 'telnet_password', 'snmp_auth_password', 'snmp_privacy_password', 'pon_type'] as $optionalSetting) {
            if (blank($data[$optionalSetting] ?? null)) {
                unset($data[$optionalSetting]);
            }
        }
        $olt->update($data);

        return redirect()->route('admin.olt.index')->with('success', 'OLT updated.');
    }

    public function destroy(OltDevice $olt)
    {
        if ($olt->onus()->exists()) {
            return back()->withErrors(['delete' => 'OLT has ONUs registered. Remove them first.']);
        }

        $olt->delete();

        return redirect()->route('admin.olt.index')->with('success', 'OLT deleted.');
    }

    /** Re-check ONUs: connect over Telnet, auto-detect brand, refresh the ONU list. */
    public function syncOnus(OltDevice $olt, \App\Services\Olt\OltDiscoveryService $discovery)
    {
        $result = $discovery->sync($olt);

        return back()->with('sync_result', $result);
    }

    public function checkPorts(OltDevice $olt)
    {
        $ports = [
            'Web ('.strtoupper($olt->web_protocol).')' => $olt->web_port,
            'Telnet' => $olt->telnet_port,
        ];
        $results = [$this->checkSnmp($olt)];

        foreach ($ports as $service => $port) {
            $errno = 0;
            $error = '';
            $socket = @stream_socket_client(
                'tcp://'.$olt->host.':'.$port,
                $errno,
                $error,
                3,
                STREAM_CLIENT_CONNECT
            );

            $results[] = [
                'service' => $service,
                'port' => $port,
                'open' => is_resource($socket),
                'message' => is_resource($socket) ? 'Reachable' : ($error ?: 'Connection failed'),
            ];

            if (is_resource($socket)) {
                fclose($socket);
            }
        }

        return back()->with('port_check_results', $results);
    }

    protected function checkSnmp(OltDevice $olt): array
    {
        $result = [
            'service' => 'SNMP (UDP)',
            'port' => $olt->snmp_port,
            'open' => false,
            'message' => 'SNMP check unavailable',
        ];

        if ($olt->snmp_version === '3' && function_exists('snmp3_get')) {
            try {
                $response = @snmp3_get(
                    'udp:'.$olt->host.':'.$olt->snmp_port,
                    $olt->snmp_username,
                    $olt->snmp_security_level,
                    $olt->snmp_auth_protocol ?? '',
                    $olt->snmp_auth_password ?? '',
                    $olt->snmp_privacy_protocol ?? '',
                    $olt->snmp_privacy_password ?? '',
                    '.1.3.6.1.2.1.1.1.0',
                    1_500_000,
                    1
                );
                $result['open'] = $response !== false;
                $result['message'] = $result['open'] ? 'SNMPv3 response received' : 'No SNMPv3 response; check credentials and UDP port';
            } catch (\Throwable $exception) {
                $result['message'] = 'SNMPv3 request failed';
            }

            return $result;
        }

        if (in_array($olt->snmp_version, ['1', '2c'], true)
            && ($olt->snmp_version === '1' ? function_exists('snmpget') : function_exists('snmp2_get'))) {
            try {
                $target = 'udp:'.$olt->host.':'.$olt->snmp_port;
                $response = $olt->snmp_version === '1'
                    ? @snmpget($target, $olt->snmp_community, '.1.3.6.1.2.1.1.1.0', 1_500_000, 1)
                    : @snmp2_get($target, $olt->snmp_community, '.1.3.6.1.2.1.1.1.0', 1_500_000, 1);
                $result['open'] = $response !== false;
                $result['message'] = $result['open'] ? 'SNMP response received' : 'No SNMP response; check community and UDP port';
            } catch (\Throwable $exception) {
                $result['message'] = 'SNMP request failed';
            }

            return $result;
        }

        $result['message'] = 'PHP SNMP extension is not installed; SNMP response could not be checked';

        return $result;
    }

    /** All ONUs list. */
    public function onus(Request $request)
    {
        $query = OnuDevice::with(['olt', 'customer']);

        if ($term = $request->get('search')) {
            $query->where(function ($q) use ($term) {
                $q->where('serial_number', 'like', "%{$term}%")
                    ->orWhere('pon_port', 'like', "%{$term}%")
                    ->orWhere('onu_id', 'like', "%{$term}%");
            });
        }

        if ($oltId = $request->get('olt_id')) {
            $query->where('olt_id', $oltId);
        }

        if ($request->has('offline')) {
            $query->where('is_online', false);
        }

        $onus = $query->orderBy('serial_number')->paginate(25)->withQueryString();
        $this->attachCustomersBySerial($onus->getCollection());

        return view('admin.olt.onus', [
            'onus' => $onus,
            'olts' => OltDevice::orderBy('name')->get(),
        ]);
    }

    protected function validated(Request $request, ?OltDevice $olt = null): array
    {
        $protocol = $request->input('connection_protocol');
        $snmpV3 = $request->input('snmp_version') === '3';
        $securityLevel = $request->input('snmp_security_level');

        return $request->validate([
            'name' => 'required|string|max:255',
            'host' => 'required|string|max:255',
            'connection_protocol' => ['required', Rule::in(['web', 'telnet', 'snmp'])],
            'pon_type' => ['nullable', Rule::in(['gpon', 'epon'])],
            'snmp_port' => [Rule::requiredIf($protocol === 'snmp'), 'nullable', 'integer', 'min:1', 'max:65535'],
            'snmp_community' => [Rule::requiredIf($protocol === 'snmp' && !$snmpV3 && blank($olt?->snmp_community)), 'nullable', 'string', 'max:100'],
            'snmp_version' => [Rule::requiredIf($protocol === 'snmp'), 'nullable', Rule::in(['1', '2c', '3'])],
            'web_protocol' => 'required|in:http,https',
            'web_port' => [Rule::requiredIf($protocol === 'web'), 'nullable', 'integer', 'min:1', 'max:65535'],
            'web_username' => [Rule::requiredIf($protocol === 'web'), 'nullable', 'string', 'max:255'],
            'web_password' => [Rule::requiredIf($protocol === 'web' && blank($olt?->web_password)), 'nullable', 'string', 'max:1000'],
            'telnet_port' => [Rule::requiredIf($protocol === 'telnet'), 'nullable', 'integer', 'min:1', 'max:65535'],
            'telnet_username' => [Rule::requiredIf($protocol === 'telnet'), 'nullable', 'string', 'max:255'],
            'telnet_password' => [Rule::requiredIf($protocol === 'telnet' && blank($olt?->telnet_password)), 'nullable', 'string', 'max:1000'],
            'snmp_username' => [Rule::requiredIf($protocol === 'snmp' && $snmpV3), 'nullable', 'string', 'max:255'],
            'snmp_security_level' => [Rule::requiredIf($protocol === 'snmp' && $snmpV3), 'nullable', Rule::in(['noAuthNoPriv', 'authNoPriv', 'authPriv'])],
            'snmp_auth_protocol' => [Rule::requiredIf($protocol === 'snmp' && $snmpV3 && in_array($securityLevel, ['authNoPriv', 'authPriv'], true)), 'nullable', Rule::in(['MD5', 'SHA', 'SHA256'])],
            'snmp_auth_password' => [Rule::requiredIf($protocol === 'snmp' && $snmpV3 && in_array($securityLevel, ['authNoPriv', 'authPriv'], true) && blank($olt?->snmp_auth_password)), 'nullable', 'string', 'min:8', 'max:1000'],
            'snmp_privacy_protocol' => [Rule::requiredIf($protocol === 'snmp' && $snmpV3 && $securityLevel === 'authPriv'), 'nullable', Rule::in(['DES', 'AES'])],
            'snmp_privacy_password' => [Rule::requiredIf($protocol === 'snmp' && $snmpV3 && $securityLevel === 'authPriv' && blank($olt?->snmp_privacy_password)), 'nullable', 'string', 'min:8', 'max:1000'],
            'brand' => 'nullable|string|max:100',
            'model' => 'nullable|string|max:100',
            'firmware_version' => 'nullable|string|max:100',
            'zone_id' => 'nullable|exists:zones,id',
            'location' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'is_enabled' => 'nullable|boolean',
        ]);
    }

    protected function attachCustomersBySerial($onus): void
    {
        $serials = $onus->filter(fn ($onu) => !$onu->customer_id)->pluck('serial_number')->filter()->unique();
        if ($serials->isEmpty()) {
            return;
        }

        $customers = Customer::whereIn('onu_serial', $serials)->get()->keyBy('onu_serial');

        foreach ($onus as $onu) {
            if ($onu->customer || !$customers->has($onu->serial_number)) {
                continue;
            }

            $customer = $customers->get($onu->serial_number);
            if (!$customer->olt_id || (int) $customer->olt_id === (int) $onu->olt_id) {
                $onu->setRelation('customer', $customer);
            }
        }
    }
}
