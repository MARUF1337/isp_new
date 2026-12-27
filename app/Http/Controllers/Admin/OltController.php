<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\OnuDevice;
use App\Models\OltDevice;
use App\Models\Zone;
use Illuminate\Http\Request;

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
        OltDevice::create($this->validated($request));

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
        $olt->update($this->validated($request, $olt->id));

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

    public function checkPorts(OltDevice $olt)
    {
        $ports = [
            'Web ('.strtoupper($olt->web_protocol).')' => $olt->web_port,
            'Telnet' => $olt->telnet_port,
        ];
        $results = [];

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

    protected function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'host' => 'required|string|max:255',
            'snmp_port' => 'nullable|integer|min:1|max:65535',
            'snmp_community' => 'nullable|string|max:100',
            'snmp_version' => 'nullable|in:1,2c,3',
            'web_protocol' => 'required|in:http,https',
            'web_port' => 'required|integer|min:1|max:65535',
            'telnet_port' => 'required|integer|min:1|max:65535',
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
