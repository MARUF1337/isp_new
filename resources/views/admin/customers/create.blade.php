@extends('layouts.app')
@section('title', 'Add Customer')

@section('content')
@php($only = old('mode', request('mode')) === 'only')
@include('admin.partials._page-header', ['title' => $only ? 'Create Only' : 'Create New Client', 'subtitle' => $only ? 'Save to Pending Accounts for later renewal.' : 'Saving records the first monthly recharge.'])

<form method="POST" action="{{ route('admin.customers.store') }}" class="max-w-4xl space-y-6">
    @csrf
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="font-semibold text-gray-900 dark:text-white mb-4">Client Type</h2>
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Account Type</label>
            <select name="mode" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                <option value="new" @selected(old('mode', request('mode')) === 'new')>Client</option>
                <option value="only" @selected(old('mode', request('mode')) === 'only')>Client Only</option>
            </select>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="font-semibold text-gray-900 dark:text-white mb-4">Personal Information</h2>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Full Name <span class="text-rose-500">*</span></label>
                <input type="text" name="full_name" value="{{ old('full_name') }}" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Full Name (Bengali)</label>
                <input type="text" name="full_name_bn" value="{{ old('full_name_bn') }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Primary Mobile <span class="text-rose-500">*</span></label>
                <input type="text" name="phone_primary" value="{{ old('phone_primary') }}" required placeholder="01XXXXXXXXX" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Secondary Mobile</label>
                <input type="text" name="phone_secondary" value="{{ old('phone_secondary') }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Address</label>
                <input type="text" name="address" value="{{ old('address') }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">District</label>
                <input type="text" name="district" value="{{ old('district') }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Upazila</label>
                <input type="text" name="upazila" value="{{ old('upazila') }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="font-semibold text-gray-900 dark:text-white mb-4">Connection & Assignment</h2>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">PPPoE Username <span class="text-rose-500">*</span></label>
                <input type="text" name="pppoe_username" value="{{ old('pppoe_username') }}" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm font-mono">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">PPPoE Password</label>
                <input type="text" name="pppoe_password" value="{{ old('pppoe_password') }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm font-mono">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Router <span class="text-rose-500">*</span></label>
                <select name="router_id" id="routerSelect" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— Select —</option>
                    @foreach($routers as $router)<option value="{{ $router->id }}" @selected(old('router_id') == $router->id)>{{ $router->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Package <span class="text-rose-500">*</span></label>
                <select name="package_id" id="packageSelect" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— Select router first —</option>
                    @foreach($packages as $package)
                        <option value="{{ $package->id }}" data-router="{{ $package->router_id }}" data-price="{{ $package->monthly_price }}" @selected(old('package_id') == $package->id)>{{ $package->name }} @if(!$only && $prices->has($package->id)) ? Debit ?{{ $prices[$package->id] }} ? @endif (৳{{ number_format($package->monthly_price, 0) }}) @if(!$package->routerProfile)⚠ orphaned @endif</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Zone</label>
                <select name="zone_id" @required(auth()->user()->isAccountReseller()) class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— None —</option>
                    @foreach($zones as $zone)<option value="{{ $zone->id }}" @selected(old('zone_id') == $zone->id)>{{ $zone->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Reseller</label>
                <select name="reseller_id" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— Direct customer —</option>
                    @foreach($resellers as $reseller)<option value="{{ $reseller->id }}" @selected(old('reseller_id') == $reseller->id)>{{ $reseller->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">OLT Device</label>
                <select name="olt_id" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— None —</option>
                    @foreach($olts as $olt)<option value="{{ $olt->id }}" @selected(old('olt_id') == $olt->id)>{{ $olt->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">PON Port</label>
                <input type="text" name="pon_port" value="{{ old('pon_port') }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="font-semibold text-gray-900 dark:text-white mb-4">Billing</h2>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Monthly Bill (BDT)</label>
                <input type="hidden" name="is_vip" value="0">
                <label><input type="checkbox" name="is_vip" value="1" @checked(old('is_vip', $customer->is_vip ?? false))> VIP</label>
                <input type="number" name="monthly_bill" id="monthlyBill" value="{{ old('monthly_bill') }}" min="0" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                <p class="mt-1 text-xs text-gray-500">Auto-fills from selected package.</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Installation Charge (BDT)</label>
                <input type="number" name="installation_charge" value="{{ old('installation_charge', 0) }}" min="0" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Previous Due (BDT)</label>
                <input type="number" name="previous_due" value="{{ old('previous_due', 0) }}" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Registration Date</label>
                <input type="date" name="registration_date" value="{{ old('registration_date', now()->toDateString()) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Expiration Date</label>
                <output>{{ $only ? 'Set on first renewal' : \App\Models\Package::calendarNow()->addMonthNoOverflow()->toDateString() }}</output>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Portal Password (customer login)</label>
                <input type="password" name="portal_password" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="font-semibold text-gray-900 dark:text-white mb-4">Technical / Notes</h2>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">MAC Address</label>
                <input type="text" name="mac_address" value="{{ old('mac_address') }}" placeholder="AA:BB:CC:DD:EE:FF" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm font-mono">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Static IP (optional)</label>
                <input type="text" name="static_ip" value="{{ old('static_ip') }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm font-mono">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">ONU Serial</label>
                <input type="text" name="onu_serial" value="{{ old('onu_serial') }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm font-mono">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">GPS Latitude / Longitude</label>
                <div class="flex gap-2">
                    <input type="text" name="gps_latitude" value="{{ old('gps_latitude') }}" placeholder="23.8103" class="w-1/2 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <input type="text" name="gps_longitude" value="{{ old('gps_longitude') }}" placeholder="90.4125" class="w-1/2 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                </div>
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Notes</label>
                <textarea name="notes" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">{{ old('notes') }}</textarea>
            </div>
        </div>
        
    </div>

    <div class="flex items-center gap-3">
        <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-sky-600 text-white text-sm font-medium rounded-lg hover:bg-sky-700"><i data-lucide="save" class="w-4 h-4"></i>Save Customer</button>
        <a href="{{ route(auth()->user()->managed_access && auth()->user()->isAccountReseller() ? 'admin.operator' : 'admin.customers.index') }}" class="text-sm text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">Cancel</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
const pkgSel = document.getElementById('packageSelect');
const billInput = document.getElementById('monthlyBill');
function filterPkgs() {
    const rid = document.getElementById('routerSelect').value;
    let first = true;
    pkgSel.querySelectorAll('option').forEach(opt => {
        if (!opt.value) return;
        const match = !rid || opt.dataset.router === rid;
        opt.hidden = !match;
        if (match && first) { pkgSel.value = opt.value; billInput.value = opt.dataset.price; first = false; }
    });
    if (first) { pkgSel.value = ''; billInput.value = ''; }
}
document.getElementById('routerSelect').addEventListener('change', filterPkgs);
pkgSel.addEventListener('change', () => {
    const opt = pkgSel.selectedOptions[0];
    if (opt && opt.dataset.price) billInput.value = opt.dataset.price;
});
@if(old('router_id')) filterPkgs(); @endif
</script>
@endpush
