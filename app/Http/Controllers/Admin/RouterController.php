<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Router;
use App\Models\RouterProfile;
use App\Models\RouterSyncLog;
use App\Services\MikroTik\MikroTikException;
use App\Services\MikroTik\ProvisioningService;
use App\Services\MikroTik\RouterManager;
use App\Services\MikroTik\SyncService;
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
        $data = $this->validated($request);
        $data['password_encrypted'] = Crypt::encryptString($data['password']);
        unset($data['password']);

        Router::create($data);

        return redirect()->route('admin.routers.index')->with('success', 'Router added. Use "Test Connection" to verify API access.');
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
        $data = $this->validated($request, $router->id);

        if ($request->filled('password')) {
            $data['password_encrypted'] = Crypt::encryptString($request->input('password'));
        }
        unset($data['password']);

        $router->update($data);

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
            'protocol' => ['required', Rule::in(['api', 'api-ssl'])],
            // ANY custom port allowed; defaults 8728/8729 suggested in UI
            'port' => 'required|integer|min:1|max:65535',
            'username' => 'required|string|max:64',
            'password' => $ignoreId ? 'nullable|string' : 'required|string',
            'zone_id' => 'nullable|exists:zones,id',
            'location' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'connection_timeout' => 'required|integer|min:1|max:120',
            'is_enabled' => 'nullable|boolean',
        ]);
    }
}