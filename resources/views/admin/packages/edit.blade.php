@extends('layouts.app')
@section('title', 'Edit Package')

@section('content')
@include('admin.partials._page-header', ['title' => 'Edit: ' . $package->name, 'subtitle' => 'Profile mapping: ' . ($package->routerProfile->name ?? 'ORPHANED — profile missing on router')])

<form method="POST" action="{{ route('admin.packages.update', $package) }}" class="max-w-3xl space-y-6">
    @csrf
    @method('PUT')

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Package Name <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $package->name) }}" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Name (Bengali)</label>
                <input type="text" name="name_bn" value="{{ old('name_bn', $package->name_bn) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">MikroTik Router <span class="text-rose-500">*</span></label>
                <select name="router_id" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    @foreach($routers as $router)
                        <option value="{{ $router->id }}" @selected(old('router_id', $package->router_id) == $router->id)>{{ $router->name }} ({{ $router->host }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">MikroTik Profile <span class="text-rose-500">*</span></label>
                <div class="flex gap-2">
                    <select name="profile_name" id="profileSelect" required
                        class="flex-1 w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                        <option value="{{ old('profile_name', $package->routerProfile->name ?? '') }}">
                            {{ old('profile_name', $package->routerProfile->name ?? 'Select a profile') }}
                        </option>
                    </select>
                    <button type="button" id="fetchBtn" onclick="fetchProfiles()" disabled title="Reload profiles from the router"
                        class="px-3 rounded-lg border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 text-sm">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    </button>
                </div>
                <p id="fetchStatus" class="mt-1 text-xs text-gray-500">Choose a router and connection type - profiles load automatically.</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Connection Type</label>
                <select name="connection_type" id="protocolSelect" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="pppoe" @selected(old('connection_type', $package->connection_type) === 'pppoe')>PPPoE</option>
                    <option value="hotspot" @selected(old('connection_type', $package->connection_type) === 'hotspot')>Hotspot</option>
                </select>
                <p class="mt-1 text-xs text-gray-500">Mapped profile: <span class="font-mono">{{ $package->routerProfile->name ?? 'none' }}</span></p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Download Speed (Kbps) <span class="text-rose-500">*</span></label>
                <input type="number" name="download_speed" value="{{ old('download_speed', $package->download_speed) }}" min="1" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Upload Speed (Kbps) <span class="text-rose-500">*</span></label>
                <input type="number" name="upload_speed" value="{{ old('upload_speed', $package->upload_speed) }}" min="1" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Monthly Price (BDT) <span class="text-rose-500">*</span></label>
                <input type="number" name="monthly_price" value="{{ old('monthly_price', $package->monthly_price) }}" min="0" step="0.01" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Reseller Price (BDT)</label>
                <input type="number" name="reseller_price" value="{{ old('reseller_price', $package->reseller_price) }}" min="0" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Installation Charge (BDT)</label>
                <input type="number" name="installation_charge" value="{{ old('installation_charge', $package->installation_charge) }}" min="0" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Validity</label>
                    <input type="number" name="validity" value="{{ old('validity', $package->validity) }}" min="1" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Unit</label>
                    <select name="validity_unit" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                        <option value="days" @selected(old('validity_unit', $package->validity_unit) === 'days')>Days</option>
                        <option value="months" @selected(old('validity_unit', $package->validity_unit) === 'months')>Months</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Color</label>
                <div class="flex items-center gap-2">
                    <input type="color" name="color" value="{{ old('color', $package->color ?? '#3b82f6') }}" class="w-10 h-10 rounded cursor-pointer border border-gray-300 dark:border-gray-600">
                    <span class="text-xs text-gray-500">Color square shown in package list</span>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Volume</label>
                <input type="text" name="volume" value="{{ old('volume', $package->volume ?? 'Unlimited') }}" placeholder="e.g. Unlimited, 100GB" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Privacy <span class="text-rose-500">*</span></label>
                <select name="privacy" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="private" @selected(old('privacy', $package->privacy ?? 'private') === 'private')>Private</option>
                    <option value="public" @selected(old('privacy', $package->privacy) === 'public')>Public</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Discount (%)</label>
                <input type="number" name="discount_percentage" value="{{ old('discount_percentage', $package->discount_percentage) }}" min="0" max="100" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">VAT (%)</label>
                <input type="number" name="vat_percentage" value="{{ old('vat_percentage', $package->vat_percentage) }}" min="0" max="100" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
        </div>
        <div class="mt-4">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Description</label>
            <textarea name="description" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">{{ old('description', $package->description) }}</textarea>
        </div>
        <div class="mt-4 flex items-center gap-6">
            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $package->is_active)) class="rounded border-gray-300 text-sky-600"> Active
            </label>
            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="hidden" name="show_in_portal" value="0">
                <input type="checkbox" name="show_in_portal" value="1" @checked(old('show_in_portal', $package->show_in_portal)) class="rounded border-gray-300 text-sky-600"> Visible in customer portal
            </label>
        </div>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-sky-600 text-white text-sm font-medium rounded-lg hover:bg-sky-700"><i data-lucide="save" class="w-4 h-4"></i>Update Package</button>
        <a href="{{ route('admin.packages.index') }}" class="text-sm text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">Cancel</a>
    </div>
</form>

@push('scripts')
<script>
const csrf = document.querySelector('meta[name=csrf-token]').content;
const routerSel = document.querySelector('select[name=router_id]');
const protocolSel = document.getElementById('protocolSelect');
const fetchBtn = document.getElementById('fetchBtn');
const profileSel = document.getElementById('profileSelect');
const statusEl = document.getElementById('fetchStatus');
const currentProfile = @json($package->routerProfile->name ?? '');
let loadedKey = '';

function setStatus(text, tone) {
    const colors = { error: 'text-rose-500', ok: 'text-emerald-600', busy: 'text-sky-600' };
    statusEl.className = 'mt-1 text-xs ' + (colors[tone] || 'text-gray-500');
    statusEl.textContent = text;
}

function editKey() { return routerSel.value + '|' + protocolSel.value; }

function resetProfiles() {
    loadedKey = '';
    profileSel.disabled = false;
    profileSel.innerHTML = '<option value="">Select a profile</option>';
    fetchBtn.disabled = !(routerSel.value && protocolSel.value);
    setStatus('Choose a router and connection type - profiles load automatically.');
    autoFetch();
}

function autoFetch() {
    if (routerSel.value && protocolSel.value && loadedKey !== editKey()) fetchProfiles();
}

routerSel.addEventListener('change', resetProfiles);
protocolSel.addEventListener('change', resetProfiles);

async function fetchProfiles() {
    if (!routerSel.value || !protocolSel.value) return;
    const k = editKey();
    fetchBtn.disabled = true;
    setStatus('Loading profiles from the router...', 'busy');

    try {
        const res = await fetch('{{ route("admin.packages.fetch-profiles.for", $package) }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ router_id: routerSel.value, connection_type: protocolSel.value })
        });
        const data = await res.json();

        if (!data.ok) {
            setStatus(data.message || 'Could not load profiles from the router.', 'error');
            return;
        }

        loadedKey = k;
        const profiles = data.profiles || [];
        const esc = v => String(v).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

        profileSel.innerHTML = '<option value="">Select a profile</option>' +
            profiles.map(p => '<option value="' + esc(p.name) + '">' + esc(p.name) +
                (p.rate_limit ? ' - ' + esc(p.rate_limit) : '') + '</option>').join('');

        if (profiles.some(p => p.name === currentProfile)) {
            profileSel.value = currentProfile;
        }

        setStatus(profiles.length + ' profile(s) loaded.', 'ok');
    } catch (e) {
        setStatus('Error: ' + e.message, 'error');
    }

    fetchBtn.disabled = false;
}

fetchBtn.disabled = !(routerSel.value && protocolSel.value);
autoFetch();
</script>
@endpush
@endsection
