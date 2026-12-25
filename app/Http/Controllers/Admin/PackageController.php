<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Router;
use App\Models\RouterProfile;
use App\Services\MikroTik\MikroTikException;
use App\Services\MikroTik\ProvisioningService;
use App\Support\PackageSchema;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PackageController extends Controller
{
    public function __construct(protected ProvisioningService $mikrotik) {}

    public function index(Request $request)
    {
        $calendar = Package::calendarNow();
        $query = Package::with(['router', 'routerProfile'])->withCount('customers');

        // Text search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('connection_type', 'like', "%{$search}%")
                    ->orWhereHas('router', fn ($r) => $r->where('name', 'like', "%{$search}%"));
            });
        }

        // Filter: server
        if ($server = $request->input('server')) {
            $query->where('router_id', $server);
        }

        // Filter: protocol
        if ($protocol = $request->input('protocol')) {
            $query->where('connection_type', $protocol);
        }

        // Filter: speed (download_speed in Kbps)
        if ($speed = $request->input('speed')) {
            $query->where('download_speed', $speed);
        }

        // Filter: validity
        if ($validity = $request->input('validity')) {
            if ($validity === 'months') {
                $query->where('validity_unit', 'months');
            } else {
                $query->where('validity_unit', 'days')->where('validity', $validity);
            }
        }

        // Filter: price range
        if ($minPrice = $request->input('min_price')) {
            $query->where('monthly_price', '>=', $minPrice);
        }
        if ($maxPrice = $request->input('max_price')) {
            $query->where('monthly_price', '<=', $maxPrice);
        }

        // Sort
        $sort = $request->input('sort', 'name');
        $dir = $request->input('dir', 'asc');
        $allowed = ['id', 'name', 'connection_type', 'download_speed', 'monthly_price', 'validity', 'volume', 'customers_count', 'privacy', 'is_active'];
        if ($sort === 'validity') {
            $direction = $dir === 'desc' ? 'desc' : 'asc';
            $query->orderByRaw("case when validity_unit = 'months' then validity * ? else validity end ".$direction, [$calendar->daysInMonth]);
        } elseif (in_array($sort, $allowed)) {
            $query->orderBy($sort, $dir);
        } else {
            $query->orderBy('name', 'asc');
        }

        $perPage = $request->input('per_page', 10);
        $packages = $query->paginate($perPage)->withQueryString();

        // Filter options
        $routers = Router::where('is_enabled', true)->orderBy('name')->get(['id', 'name']);
        $speeds = Package::distinct()->whereNotNull('download_speed')->orderBy('download_speed')->pluck('download_speed');
        $validities = Package::distinct()->where('validity_unit', 'days')->orderBy('validity')->pluck('validity');

        return view('admin.packages.index', [
            'calendar' => $calendar,
            'packages' => $packages,
            'routers' => $routers,
            'speeds' => $speeds,
            'validities' => $validities,
            'filters' => [
                'server' => $request->input('server', ''),
                'protocol' => $request->input('protocol', ''),
                'speed' => $request->input('speed', ''),
                'validity' => $request->input('validity', ''),
                'min_price' => $request->input('min_price', ''),
                'max_price' => $request->input('max_price', ''),
                'search' => $request->input('search', ''),
            ],
            'sort' => $sort,
            'dir' => $dir,
            'perPage' => $perPage,
        ]);
    }

    public function create()
    {
        return view('admin.packages.create', [
            'package' => new Package,
            'calendar' => Package::calendarNow(),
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
        $data = PackageSchema::onlyExistingColumns($data);

        $profileName = trim((string) $request->input('profile_name', ''));
        $router = Router::findOrFail($data['router_id']);
        $rateLimit = $this->mikrotik->rateLimitFor((object) [
            'download_speed' => $data['download_speed'],
            'upload_speed' => $data['upload_speed'],
        ]);

        // Read the profiles currently on the router (connection may fail).
        $profiles = [];
        $routerError = null;

        try {
            $profiles = $this->mikrotik->fetchProfiles($router, $data['connection_type']);
        } catch (MikroTikException $e) {
            $routerError = $e->getMessage();
        }

        $match = collect($profiles)->firstWhere('name', $profileName);
        $createdOnRouter = false;

        // Profile not on the router yet -> create it so PPPoE customers connect.
        if (! $match && $routerError === null) {
            try {
                $this->mikrotik->ensureProfile($router, $data['connection_type'], $profileName, $rateLimit);
                $createdOnRouter = true;
            } catch (MikroTikException $e) {
                $routerError = $e->getMessage();
            }
        }

        // Keep local router_profiles table in sync
        $routerProfile = RouterProfile::updateOrCreate(
            ['router_id' => $router->id, 'name' => $profileName, 'type' => $data['connection_type']],
            ['attributes' => $match['raw'] ?? null, 'is_managed' => $match !== null || $createdOnRouter]
        );

        $data['router_profile_id'] = $routerProfile->id;
        Package::create($data);

        if ($createdOnRouter) {
            $message = "Plan created. MikroTik profile \"{$profileName}\" was created on {$router->name} — customers on this plan will connect.";
        } elseif ($routerError !== null) {
            $message = "Plan created, but {$router->name} could not be reached: {$routerError} "
                ."The profile \"{$profileName}\" will be created on the router as soon as it is online and a customer is provisioned.";
        } else {
            $message = 'Package created and mapped to the existing MikroTik profile.';
        }

        return redirect()->route('admin.packages.index')->with('success', $message);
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
            'calendar' => Package::calendarNow(),
            'package' => $package->load(['router', 'routerProfile']),
            'routers' => Router::where('is_enabled', true)->orWhere('id', $package->router_id)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Package $package)
    {
        $data = $this->validated($request, $package);
        $data = PackageSchema::onlyExistingColumns($data);

        // Optional remap to another profile (created on the router when missing).
        $profileName = trim((string) $request->input('profile_name', ''));

        if ($profileName !== '' && ($profileName !== $package->routerProfile?->name
            || (int) $data['router_id'] !== (int) $package->router_id || $data['connection_type'] !== $package->connection_type)) {
            $router = Router::findOrFail($data['router_id']);
            $rateLimit = $this->mikrotik->rateLimitFor((object) [
                'download_speed' => $data['download_speed'],
                'upload_speed' => $data['upload_speed'],
            ]);

            $profiles = [];
            $routerError = null;

            try {
                $profiles = $this->mikrotik->fetchProfiles($router, $data['connection_type']);
            } catch (MikroTikException $e) {
                $routerError = $e->getMessage();
            }

            $match = collect($profiles)->firstWhere('name', $profileName);
            $createdOnRouter = false;

            if (! $match && $routerError === null) {
                try {
                    $this->mikrotik->ensureProfile($router, $data['connection_type'], $profileName, $rateLimit);
                    $createdOnRouter = true;
                } catch (MikroTikException $e) {
                    $routerError = $e->getMessage();
                }
            }

            $routerProfile = RouterProfile::updateOrCreate(
                ['router_id' => $router->id, 'name' => $profileName, 'type' => $data['connection_type']],
                ['attributes' => $match['raw'] ?? null, 'is_managed' => $match !== null || $createdOnRouter]
            );

            $data['router_profile_id'] = $routerProfile->id;
        }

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
        $package->update(['is_active' => ! $package->is_active]);

        return back()->with('success', 'Package status updated.');
    }

    protected function validated(Request $request, ?Package $package = null): array
    {
        $package ??= new Package;
        if (! $package->exists && ! $request->hasAny(['speed_mbps', 'download_speed', 'upload_speed'])) {
            $request->merge(['speed_mbps' => 10]);
        }
        $units = $package->hasMultiMonthTerm() ? ['days', 'months', 'existing_months'] : ['days', 'months'];
        $mappingChanged = (int) $request->input('router_id') !== (int) $package->router_id
            || $request->input('connection_type') !== $package->connection_type;
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'name_bn' => 'nullable|string|max:255',
            'color' => ['sometimes', 'required', Rule::in(array_keys($package->cardColors()))],
            'router_id' => 'required|exists:routers,id',
            'connection_type' => 'required|in:pppoe,hotspot',
            'profile_name' => [Rule::requiredIf(! $package->exists || $mappingChanged), 'nullable', 'string', 'max:255', 'not_in:__new__'],
            'speed_mbps' => 'sometimes|required|numeric|decimal:0,3|min:0.001|max:4294967.295',
            'download_speed' => 'required_without:speed_mbps|integer|min:1',
            'upload_speed' => 'required_without:speed_mbps|integer|min:1',
            'monthly_price' => 'required|numeric|min:0',
            'otc' => 'nullable|numeric|min:0',
            'reseller_price' => 'nullable|numeric|min:0',
            'installation_charge' => 'nullable|numeric|min:0',
            'validity' => 'exclude_unless:validity_unit,days|required|integer|min:1|max:4294967295',
            'validity_hour' => 'nullable|integer|min:0|max:23',
            'validity_unit' => ['required', Rule::in($units)],
            'volume_gb' => 'nullable|integer|min:0',
            'volume' => 'nullable|string|max:50',
            'privacy' => 'required|in:private,public',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'vat_percentage' => 'nullable|numeric|min:0|max:100',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
            'show_in_portal' => 'nullable|boolean',
        ]);

        if (isset($data['speed_mbps'])) {
            $speed = (int) round($data['speed_mbps'] * 1000);
            $data['download_speed'] = $speed;
            $data['upload_speed'] = $speed === $package->download_speed ? $package->upload_speed : $speed;
        }
        if (array_key_exists('volume_gb', $data)) {
            $gb = (int) $data['volume_gb'];
            $data['volume'] = $package->exists && $gb === $package->getVolumeGb()
                ? $package->volume : ($gb > 0 ? $gb.'GB' : 'Unlimited');
        }
        if ($data['validity_unit'] !== 'days') {
            $data['validity'] = $data['validity_unit'] === 'existing_months' ? $package->validity : 1;
            $data['validity_unit'] = 'months';
        }
        foreach (['validity_hour', 'otc'] as $optional) {
            if (array_key_exists($optional, $data)) {
                $data[$optional] ??= 0;
            }
        }
        unset($data['speed_mbps'], $data['volume_gb'], $data['profile_name']);

        return $data;
    }
}
