<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Router;
use App\Models\RouterProfile;
use App\Services\MikroTik\MikroTikException;
use App\Services\MikroTik\ProvisioningService;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    public function __construct(protected ProvisioningService $mikrotik) {}

    public function index()
    {
        return view('admin.packages.index', [
            'packages' => Package::with(['router', 'routerProfile'])
                ->withCount('customers')
                ->orderBy('name')
                ->paginate(20),
        ]);
    }

    public function create()
    {
        return view('admin.packages.create', [
            'routers' => Router::where('is_enabled', true)->orderBy('name')->get(),
        ]);
    }

    /**
     * MANDATORY WORKFLOW: fetch existing profiles from a router.
     * Returns profile list for the form's select box. Never creates profiles.
     */
    public function fetchProfiles(Request $request)
    {
        $data = $request->validate([
            'router_id' => 'required|exists:routers,id',
            'connection_type' => 'required|in:pppoe,hotspot',
        ]);

        try {
            $router = Router::findOrFail($data['router_id']);
            $profiles = $this->mikrotik->fetchProfiles($router, $data['connection_type']);

            return response()->json(['ok' => true, 'profiles' => $profiles]);
        } catch (MikroTikException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        // Verify the profile actually exists on the router
        try {
            $router = Router::findOrFail($data['router_id']);
            $profiles = $this->mikrotik->fetchProfiles($router, $data['connection_type']);
        } catch (MikroTikException $e) {
            return back()->withInput()->withErrors(['router_id' => $e->getMessage()]);
        }

        $profileName = $request->input('profile_name');
        $match = collect($profiles)->firstWhere('name', $profileName);

        if (!$match) {
            return back()->withInput()->withErrors([
                'profile_name' => 'The selected profile no longer exists on the router. Refresh the profile list and choose again.',
            ]);
        }

        // Keep local router_profiles table in sync
        $routerProfile = RouterProfile::updateOrCreate(
            ['router_id' => $router->id, 'name' => $profileName, 'type' => $data['connection_type']],
            ['attributes' => $match['raw'], 'is_managed' => true]
        );

        $data['router_profile_id'] = $routerProfile->id;
        Package::create($data);

        return redirect()->route('admin.packages.index')->with('success', 'Package created and mapped to existing MikroTik profile.');
    }

    public function show(Package $package)
    {
        return view('admin.packages.show', [
            'package' => $package->load(['router', 'routerProfile']),
            'customers' => $package->customers()->with('router')->paginate(20),
        ]);
    }

    public function edit(Package $package)
    {
        return view('admin.packages.edit', [
            'package' => $package->load(['router', 'routerProfile']),
            'routers' => Router::where('is_enabled', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Package $package)
    {
        $data = $this->validated($request, $package->id);
        $package->update($data);

        return redirect()->route('admin.packages.index')->with('success', 'Package updated.');
    }

    public function destroy(Package $package)
    {
        if ($package->customers()->exists()) {
            return back()->withErrors(['delete' => 'Package has customers. Migrate them first.']);
        }

        $package->delete();

        return redirect()->route('admin.packages.index')->with('success', 'Package deleted.');
    }

    public function toggle(Package $package)
    {
        $package->update(['is_active' => !$package->is_active]);

        return back()->with('success', 'Package status updated.');
    }

    protected function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'name_bn' => 'nullable|string|max:255',
            'router_id' => 'required|exists:routers,id',
            'connection_type' => 'required|in:pppoe,hotspot',
            'download_speed' => 'required|integer|min:1',
            'upload_speed' => 'required|integer|min:1',
            'monthly_price' => 'required|numeric|min:0',
            'reseller_price' => 'nullable|numeric|min:0',
            'installation_charge' => 'nullable|numeric|min:0',
            'validity' => 'required|integer|min:1',
            'validity_unit' => 'required|in:days,months',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'vat_percentage' => 'nullable|numeric|min:0|max:100',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
            'show_in_portal' => 'nullable|boolean',
        ]);
    }
}