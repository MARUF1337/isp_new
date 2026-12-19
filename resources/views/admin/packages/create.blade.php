@extends('layouts.app')
@section('title', 'New Package')

@section('content')
@include('admin.partials._page-header', ['title' => 'Create Billing Package', 'subtitle' => 'Mandatory workflow: Router → Connection type → Fetch existing profiles → Select profile → Save mapping'])

<form method="POST" action="{{ route('admin.packages.store') }}" id="packageForm" class="max-w-3xl space-y-6">
    @csrf

    {{-- Step 1 & 2: Router + Connection type --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <div class="flex items-center gap-2 mb-4">
            <span class="w-6 h-6 rounded-full bg-sky-600 text-white text-xs font-bold flex items-center justify-center">1</span>
            <h2 class="font-semibold text-gray-900 dark:text-white">Select Router & Connection Type</h2>
        </div>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">MikroTik Router <span class="text-rose-500">*</span></label>
                <select name="router_id" id="routerSelect" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— Select router —</option>
                    @foreach($routers as $router)
                        <option value="{{ $router->id }}" @selected(old('router_id') == $router->id)>{{ $router->name }} ({{ $router->host }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Connection Type <span class="text-rose-500">*</span></label>
                <div class="flex gap-3">
                    <label class="flex-1 flex items-center gap-2 px-3 py-2.5 rounded-lg border {{ old('connection_type', 'pppoe') === 'pppoe' ? 'border-sky-500 bg-sky-50 dark:bg-sky-500/10' : 'border-gray-300 dark:border-gray-600' }} cursor-pointer">
                        <input type="radio" name="connection_type" value="pppoe" {{ old('connection_type', 'pppoe') === 'pppoe' ? 'checked' : '' }} class="text-sky-600" onchange="resetProfiles()">
                        <span class="text-sm font-medium">PPPoE</span>
                    </label>
                    <label class="flex-1 flex items-center gap-2 px-3 py-2.5 rounded-lg border {{ old('connection_type') === 'hotspot' ? 'border-sky-500 bg-sky-50 dark:bg-sky-500/10' : 'border-gray-300 dark:border-gray-600' }} cursor-pointer">
                        <input type="radio" name="connection_type" value="hotspot" {{ old('connection_type') === 'hotspot' ? 'checked' : '' }} class="text-sky-600" onchange="resetProfiles()">
                        <span class="text-sm font-medium">Hotspot</span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    {{-- Step 3: Fetch + select profile --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <div class="flex items-center gap-2 mb-4">
            <span class="w-6 h-6 rounded-full bg-sky-600 text-white text-xs font-bold flex items-center justify-center">2</span>
            <h2 class="font-semibold text-gray-900 dark:text-white">Select Existing MikroTik Profile</h2>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" id="fetchBtn" onclick="fetchProfiles()" disabled class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-sky-600 text-white hover:bg-sky-700 disabled:opacity-50 disabled:cursor-not-allowed">
                <i data-lucide="cloud-download" class="w-4 h-4"></i>Fetch Profiles from Router
            </button>
            <span id="fetchStatus" class="text-sm text-gray-500"></span>
        </div>
        <div id="profileWrap" class="hidden mt-4">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Profile <span class="text-rose-500">*</span></label>
            <select name="profile_name" id="profileSelect" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                <option value="">— Select profile —</option>
            </select>
            <p class="mt-2 text-xs text-gray-500">Only profiles that exist on the router are listed. MINJU never creates new profiles or IP pools.</p>
        </div>
    </div>

    {{-- Step 4: Package details --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <div class="flex items-center gap-2 mb-4">
            <span class="w-6 h-6 rounded-full bg-sky-600 text-white text-xs font-bold flex items-center justify-center">3</span>
            <h2 class="font-semibold text-gray-900 dark:text-white">Package Details</h2>
        </div>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Package Name <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Home 10Mbps" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Name (Bengali)</label>
                <input type="text" name="name_bn" value="{{ old('name_bn') }}" placeholder="যেমন: হোম ১০ এমবিপিএস" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm font-bn">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Download Speed (Kbps) <span class="text-rose-500">*</span></label>
                <input type="number" name="download_speed" value="{{ old('download_speed', 10240) }}" min="1" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Upload Speed (Kbps) <span class="text-rose-500">*</span></label>
                <input type="number" name="upload_speed" value="{{ old('upload_speed', 10240) }}" min="1" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Monthly Price (BDT) <span class="text-rose-500">*</span></label>
                <input type="number" name="monthly_price" value="{{ old('monthly_price') }}" min="0" step="0.01" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Reseller Price (BDT)</label>
                <input type="number" name="reseller_price" value="{{ old('reseller_price') }}" min="0" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Installation Charge (BDT)</label>
                <input type="number" name="installation_charge" value="{{ old('installation_charge', 0) }}" min="0" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Validity <span class="text-rose-500">*</span></label>
                    <input type="number" name="validity" value="{{ old('validity', 30) }}" min="1" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Unit</label>
                    <select name="validity_unit" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                        <option value="days" @selected(old('validity_unit') === 'days')>Days</option>
                        <option value="months" @selected(old('validity_unit') === 'months')>Months</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Discount (%)</label>
                <input type="number" name="discount_percentage" value="{{ old('discount_percentage', 0) }}" min="0" max="100" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">VAT (%)</label>
                <input type="number" name="vat_percentage" value="{{ old('vat_percentage', 0) }}" min="0" max="100" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
        </div>
        <div class="mt-4">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Description</label>
            <textarea name="description" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">{{ old('description') }}</textarea>
        </div>
        <div class="mt-4 flex items-center gap-6">
            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-gray-300 text-sky-600"> Active
            </label>
            <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="hidden" name="show_in_portal" value="0">
                <input type="checkbox" name="show_in_portal" value="1" checked class="rounded border-gray-300 text-sky-600"> Visible in customer portal
            </label>
        </div>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-sky-600 text-white text-sm font-medium rounded-lg hover:bg-sky-700">
            <i data-lucide="save" class="w-4 h-4"></i>Save Package
        </button>
        <a href="{{ route('admin.packages.index') }}" class="text-sm text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">Cancel</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
const csrf = document.querySelector('meta[name=csrf-token]').content;
const routerSel = document.getElementById('routerSelect');
const fetchBtn = document.getElementById('fetchBtn');

routerSel.addEventListener('change', () => { fetchBtn.disabled = !routerSel.value; resetProfiles(); });

function resetProfiles() {
    document.getElementById('profileWrap').classList.add('hidden');
    document.getElementById('fetchStatus').textContent = '';
}

async function fetchProfiles() {
    const status = document.getElementById('fetchStatus');
    const type = document.querySelector('input[name=connection_type]:checked').value;
    fetchBtn.disabled = true;
    status.textContent = 'Connecting to router…';
    try {
        const res = await fetch('{{ url("admin/packages") }}/fetch-profiles', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ router_id: routerSel.value, connection_type: type })
        });
        const data = await res.json();
        if (!data.ok) { status.textContent = '✗ ' + data.message; return; }
        const sel = document.getElementById('profileSelect');
        sel.innerHTML = '<option value="">— Select profile —</option>' +
            data.profiles.map(p => `<option value="${p.name}">${p.name}${p['rate-limit'] ? ' (' + p['rate-limit'] + ')' : ''}</option>`).join('');
        document.getElementById('profileWrap').classList.remove('hidden');
        status.textContent = `✓ ${data.profiles.length} existing profiles loaded`;
    } catch (e) {
        status.textContent = '✗ ' + e.message;
    }
    fetchBtn.disabled = false;
}
</script>
@endpush
