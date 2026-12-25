<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Router;
use App\Models\RouterProfile;
use App\Models\RouterSyncLog;
use App\Services\MikroTik\MikroTikException;
use App\Services\MikroTik\ProvisioningService;
use App\Services\MikroTik\RouterManager;
use App\Services\MikroTik\RouterOsApi;
use App\Services\MikroTik\SyncService;
use App\Support\RouterSchema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;

class RouterController extends Controller
{
    public function __construct(
        protected ProvisioningService $mikrotik,
        protected SyncService $sync
    ) {}

    public function index()
    {
        // Make sure the server form columns exist before the list/queries touch them.
        RouterSchema::ensureServerColumns();

        return view('admin.routers.index', [
            'routers' => Router::withCount(['customers', 'packages'])->orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.routers.create', [
            'zones' => \App\Models\Zone::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $schema = RouterSchema::ensureServerColumns();
        if (! $schema['ok']) {
            return back()->withInput()->withErrors([
                'schema' => 'Database is not ready: '.$schema['error'].' (run: php artisan migrate)',
            ]);
        }

        $data = $this->validated($request);

        $data['dns_name'] = ! empty($data['dns_name']) ? $data['dns_name'] : null;
        $data['winbox_port'] = ! empty($data['winbox_port']) ? (int) $data['winbox_port'] : null;
        $data['web_port'] = ! empty($data['web_port']) ? (int) $data['web_port'] : null;
        $data['zone_id'] = ! empty($data['zone_id']) ? (int) $data['zone_id'] : null;

        $data['password_encrypted'] = Crypt::encryptString($data['password']);
        unset($data['password']);

        $router = Router::create(RouterSchema::onlyExistingColumns($data));

        return redirect()->route('admin.routers.index')
            ->with('success', "Server \"{$router->name}\" added. Use \"Test Connection\" to verify API access.");
    }

    public function show(Router $router)
    {
        return view('admin.routers.show', [
            'router' => $router->loadCount(['customers', 'packages']),
            'logs' => RouterSyncLog::where('router_id', $router->id)->latest()->limit(20)->get(),
        ]);
    }

    public function edit(Router $router)
    {
        return view('admin.routers.edit', [
            'router' => $router,
            'zones' => \App\Models\Zone::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Router $router)
    {
        $schema = RouterSchema::ensureServerColumns();
        if (! $schema['ok']) {
            return back()->withInput()->withErrors([
                'schema' => 'Database is not ready: '.$schema['error'].' (run: php artisan migrate)',
            ]);
        }

        $data = $this->validated($request, $router->id);

        $data['dns_name'] = ! empty($data['dns_name']) ? $data['dns_name'] : null;
        $data['winbox_port'] = ! empty($data['winbox_port']) ? (int) $data['winbox_port'] : null;
        $data['web_port'] = ! empty($data['web_port']) ? (int) $data['web_port'] : null;
        $data['zone_id'] = ! empty($data['zone_id']) ? (int) $data['zone_id'] : null;

        if ($request->filled('password')) {
            $data['password_encrypted'] = Crypt::encryptString($request->input('password'));
        }
        unset($data['password']);

        $router->update(RouterSchema::onlyExistingColumns($data));

        return redirect()->route('admin.routers.index')->with('success', 'Router updated.');
    }

    public function destroy(Router $router)
    {
        if ($router->customers()->exists()) {
            return back()->withErrors(['delete' => 'Router has customers. Reassign them first.']);
        }

        $router->delete();

        return redirect()->route('admin.routers.index')->with('success', 'Router archived.');
    }

    /** Quick connection test. */
    public function testConnection(Router $router)
    {
        $result = RouterManager::test($router);

        $router->update([
            'is_online' => $result['ok'],
            'last_connected_at' => $result['ok'] ? now() : $router->last_connected_at,
        ]);

        return response()->json($result);
    }

    /** Full diagnostic page data: DNS, TCP, TLS, auth, permissions, response time. */
    public function diagnose(Router $router)
    {
        $result = RouterManager::test($router);

        return view('admin.routers.diagnose', ['router' => $router, 'result' => $result]);
    }

    /** Existing profiles from router (for package mapping). */
    public function profiles(Router $router)
    {
        try {
            $profiles = [
                'pppoe' => $this->mikrotik->fetchProfiles($router, 'pppoe'),
                'hotspot' => $this->mikrotik->fetchProfiles($router, 'hotspot'),
            ];

            return view('admin.routers.profiles', ['router' => $router, 'profiles' => $profiles]);
        } catch (MikroTikException $e) {
            return back()->withErrors(['connection' => $e->getMessage()]);
        }
    }

    /** Sync (import) profiles into DB. */
    public function syncProfiles(Router $router)
    {
        $res = $this->sync->importProfiles($router);

        return back()->with(($res['ok'] ?? false) ? 'success' : 'error',
            ($res['ok'] ?? false)
                ? "Imported {$res['success']} profiles ({$res['failed']} failed)."
                : ($res['message'] ?? 'Sync failed.'));
    }

    public function secrets(Router $router)
    {
        try {
            $api = RouterManager::api($router);
            $secrets = $api->command('/ppp/secret/print') ?? [];
            $api->disconnect();

            return view('admin.routers.secrets', ['router' => $router, 'secrets' => $secrets]);
        } catch (MikroTikException $e) {
            return back()->withErrors(['connection' => $e->getMessage()]);
        }
    }

    public function sessions(Router $router)
    {
        try {
            $sessions = $this->mikrotik->activeSessions($router);

            return view('admin.routers.sessions', ['router' => $router, 'sessions' => $sessions]);
        } catch (MikroTikException $e) {
            return back()->withErrors(['connection' => $e->getMessage()]);
        }
    }

    public function interfaces(Router $router)
    {
        try {
            return response()->json(['ok' => true, 'interfaces' => $this->mikrotik->interfaces($router)]);
        } catch (MikroTikException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function dhcp(Router $router)
    {
        try {
            return view('admin.routers.dhcp', ['router' => $router, 'leases' => $this->mikrotik->dhcpLeases($router)]);
        } catch (MikroTikException $e) {
            return back()->withErrors(['connection' => $e->getMessage()]);
        }
    }

    public function reboot(Request $request, Router $router)
    {
        $data = $request->validate(['confirm' => 'required|accepted']);
        $res = $this->mikrotik->reboot($router, true);

        return back()->with(($res['ok'] ?? false) ? 'success' : 'error', $res['message'] ?? 'Reboot attempted.');
    }

    public function syncPreview(Router $router)
    {
        try {
            $preview = $this->sync->previewImport($router, 'pppoe');

            return view('admin.routers.sync-preview', ['router' => $router, 'preview' => $preview]);
        } catch (MikroTikException $e) {
            return back()->withErrors(['connection' => $e->getMessage()]);
        }
    }

    public function syncPush(Request $request, Router $router)
    {
        $data = $request->validate(['confirm' => 'required|accepted']);
        $res = $this->sync->pushManagedAccounts($router, true);

        return back()->with(($res['ok'] ?? false) ? 'success' : 'error',
            ($res['ok'] ?? false)
                ? "Restored {$res['success']} managed accounts ({$res['failed']} failed)."
                : ($res['message'] ?? 'Push failed.'));
    }

    public function mismatches(Router $router)
    {
        try {
            $mismatches = $this->sync->detectMismatches($router);

            return view('admin.routers.mismatches', ['router' => $router, 'mismatches' => $mismatches]);
        } catch (MikroTikException $e) {
            return back()->withErrors(['connection' => $e->getMessage()]);
        }
    }

    public function logs(Router $router)
    {
        return view('admin.routers.logs', [
            'router' => $router,
            'logs' => RouterSyncLog::where('router_id', $router->id)->latest()->paginate(25),
        ]);
    }

    protected function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'host' => 'required|string|max:255',
            'dns_name' => 'nullable|string|max:255',
            'protocol' => ['required', Rule::in(['api', 'api-ssl'])],
            // ANY custom port allowed; defaults 8728/8729 suggested in UI
            'port' => 'required|integer|min:1|max:65535',
            'winbox_port' => 'nullable|integer|min:1|max:65535',
            'web_port' => 'nullable|integer|min:1|max:65535',
            'username' => 'required|string|max:64',
            'password' => $ignoreId ? 'nullable|string' : 'required|string',
            'zone_id' => 'nullable|exists:zones,id',
            'location' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'connection_timeout' => 'required|integer|min:1|max:120',
            'is_enabled' => 'nullable|boolean',
        ]);
    }

    /* ------------------------------------------------------------------
     | Server Mikrotik management (list actions)
     * --------------------------------------------------------------- */

    /** Live ping for every server: TCP connect latency + API auth check. */
    public function ping()
    {
        $routers = Router::where('is_enabled', true)->get();
        $out = [];

        foreach ($routers as $router) {
            $tcpStart = microtime(true);
            $tcp = RouterOsApi::tcpTest($router->host, (int) $router->port, 3);
            $pingMs = $tcp['ok'] ? round((microtime(true) - $tcpStart) * 1000, 3) : null;

            $apiOk = false;
            $apiMessage = 'API not connected';

            if ($tcp['ok']) {
                try {
                    $api = RouterManager::api($router);
                    $api->disconnect();
                    $apiOk = true;
                    $apiMessage = 'API connected';
                } catch (MikroTikException $e) {
                    $apiMessage = $e->getMessage();
                }
            }

            $online = $tcp['ok'] && $apiOk;
            if ($router->is_online !== $online) {
                $router->update(['is_online' => $online, 'last_connected_at' => $online ? now() : $router->last_connected_at]);
            }

            $out[] = [
                'id' => $router->id,
                'online' => $online,
                'ping_ms' => $pingMs,
                'api_ok' => $apiOk,
                'message' => $apiMessage,
            ];
        }

        return response()->json(['ok' => true, 'servers' => $out]);
    }

    /** Flush DNS cache on the router (after English confirmation). */
    public function dnsFlush(Request $request, Router $router)
    {
        $request->validate(['confirm' => 'required|accepted']);

        try {
            $api = RouterManager::api($router);
            $res = $api->command('/ip/dns/cache/flush');
            $api->disconnect();

            $failed = RouterOsApi::isTrap($res);

            return response()->json([
                'ok' => ! $failed,
                'message' => $failed
                    ? (RouterOsApi::trapMessage($res) ?: 'DNS flush failed.')
                    : 'DNS cache flushed successfully on ' . $router->name . '.',
            ]);
        } catch (MikroTikException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /** Create a backup on the router and stream it to the browser. */
    public function backup(Router $router)
    {
        try {
            $api = RouterManager::api($router);

            $file = 'minju-' . preg_replace('/[^A-Za-z0-9_-]/', '_', $router->name) . '-' . now()->format('Ymd-His');
            $api->command('/system/backup/save', ['=name=' . $file]);

            // RouterOS writes the file asynchronously; poll for it briefly.
            $path = null;
            for ($i = 0; $i < 10; $i++) {
                usleep(300000);
                $files = $api->command('/file/print', [], ['?name=' . $file . '.backup']) ?? [];
                if (isset($files[0]['name'])) {
                    $path = $files[0]['name'];
                    break;
                }
            }

            if ($path === null) {
                $api->disconnect();

                return response()->json(['ok' => false, 'message' => 'Backup file was not created on the router.'], 422);
            }

            $content = $api->command('/file/get', ['=.id=' . $path, '=contents=']);
            $api->disconnect();

            // Some RouterOS builds refuse inline content; fall back to export text.
            $data = is_array($content) ? ($content[0]['contents'] ?? null) : null;

            if ($data === null) {
                return response()->json(['ok' => false, 'message' => 'Router did not return backup contents.'], 422);
            }

            return response($data, 200, [
                'Content-Type' => 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="' . $file . '.backup"',
                'Content-Length' => strlen($data),
            ]);
        } catch (MikroTikException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /** Change the API user's password on the router. */
    public function changeApiPassword(Request $request, Router $router)
    {
        $data = $request->validate([
            'new_password' => 'required|string|min:4|max:64',
            'confirm' => 'required|accepted',
        ]);

        try {
            $api = RouterManager::api($router);

            $users = $api->command('/user/print', [], ['?name=' . $router->username]) ?? [];
            if (! isset($users[0]['.id'])) {
                $api->disconnect();

                return response()->json(['ok' => false, 'message' => 'API user not found on router.'], 422);
            }

            $res = $api->command('/user/set', [
                '=.id=' . $users[0]['.id'],
                '=password=' . $data['new_password'],
            ]);
            $api->disconnect();

            if (RouterOsApi::isTrap($res)) {
                return response()->json(['ok' => false, 'message' => RouterOsApi::trapMessage($res) ?: 'Password change failed.'], 422);
            }

            $router->update(['password_encrypted' => Crypt::encryptString($data['new_password'])]);

            return response()->json(['ok' => true, 'message' => 'API password updated for ' . $router->username . '.']);
        } catch (MikroTikException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /** Bind IP + MAC for every PPPoE customer on this router. */
    public function macBindAll(Router $router)
    {
        try {
            $api = RouterManager::api($router);

            $customers = Customer::where('router_id', $router->id)
                ->where('connection_type', 'pppoe')
                ->whereNotNull('mac_address')
                ->whereNotIn('status', ['left', 'disabled'])
                ->get();

            $bound = 0;
            $skipped = 0;
            $failed = 0;
            $details = [];

            $existing = $api->command('/ip/arp/print') ?? [];
            $existingKeys = collect($existing)->map(fn ($r) => strtolower(($r['address'] ?? '') . '|' . ($r['mac-address'] ?? '')))->all();

            foreach ($customers as $customer) {
                $ip = $customer->static_ip;
                $mac = strtolower($customer->mac_address);

                if (! $ip) {
                    $skipped++;
                    $details[] = ['customer' => $customer->customer_id, 'note' => 'No static IP — skipped.'];
                    continue;
                }

                if (in_array(strtolower($ip . '|' . $mac), $existingKeys, true)) {
                    $skipped++;
                    continue;
                }

                $res = $api->command('/ip/arp/add', [
                    '=address=' . $ip,
                    '=mac-address=' . $mac,
                    '=arp=bound',
                    '=comment=MINJU:' . $customer->customer_id,
                ]);

                if (RouterOsApi::isTrap($res)) {
                    $failed++;
                    $details[] = ['customer' => $customer->customer_id, 'error' => RouterOsApi::trapMessage($res) ?: 'ARP add failed'];
                } else {
                    $bound++;
                }
            }

            $api->disconnect();

            return response()->json([
                'ok' => true,
                'bound' => $bound,
                'skipped' => $skipped,
                'failed' => $failed,
                'message' => "Bound {$bound} IP/MAC entries" . ($skipped ? ", skipped {$skipped}" : '') . ($failed ? ", {$failed} failed" : '') . '.',
                'details' => $details,
            ]);
        } catch (MikroTikException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /** Sync all panel PPPoE users to this router (username/password/profile/IP). */
    public function syncAccounts(Router $router)
    {
        $res = $this->sync->pushManagedAccounts($router, true);

        return response()->json($res, ($res['ok'] ?? false) ? 200 : 422);
    }
}