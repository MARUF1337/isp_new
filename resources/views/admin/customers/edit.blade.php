@extends('layouts.app')
@section('title', 'Edit: ' . $customer->full_name)

@section('content')
@include('admin.partials._page-header', ['title' => 'Edit: ' . $customer->full_name, 'subtitle' => $customer->customer_id . ' · ' . $customer->pppoe_username])

<form method="POST" action="{{ route('admin.customers.update', $customer) }}" class="max-w-4xl space-y-6">
    @csrf
    @method('PUT')

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="font-semibold text-gray-900 dark:text-white mb-4">Personal Information</h2>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Full Name <span class="text-rose-500">*</span></label>
                <input type="text" name="full_name" value="{{ old('full_name', $customer->full_name) }}" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Full Name (Bengali)</label>
                <input type="text" name="full_name_bn" value="{{ old('full_name_bn', $customer->full_name_bn) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Primary Mobile <span class="text-rose-500">*</span></label>
                <input type="text" name="phone_primary" value="{{ old('phone_primary', $customer->phone_primary) }}" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Secondary Mobile</label>
                <input type="text" name="phone_secondary" value="{{ old('phone_secondary', $customer->phone_secondary) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Email</label>
                <input type="email" name="email" value="{{ old('email', $customer->email) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Address</label>
                <input type="text" name="address" value="{{ old('address', $customer->address) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">District</label>
                <input type="text" name="district" value="{{ old('district', $customer->district) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Upazila</label>
                <input type="text" name="upazila" value="{{ old('upazila', $customer->upazila) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="font-semibold text-gray-900 dark:text-white mb-4">Connection & Assignment</h2>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">PPPoE Username <span class="text-rose-500">*</span></label>
                <input type="text" name="pppoe_username" value="{{ old('pppoe_username', $customer->pppoe_username) }}" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm font-mono">
                <p class="mt-1 text-xs text-gray-500">Changing this re-provisions the router secret on next Activate/Update.</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">PPPoE Password</label>
                <input type="text" name="pppoe_password" value="{{ old('pppoe_password', $customer->pppoe_password) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm font-mono">
                @if($customer->connection_type === 'pppoe')
                    <label class="mt-2 flex items-center gap-2 text-xs">
                        <input type="checkbox" name="sync_credentials" value="1">
                        Re-sync existing username and password to MikroTik
                    </label>
                @endif
            </div>
            @if(auth()->user()->hasAnyRole(['admin', 'super-admin']))
                <div>
                    <label class="block text-sm font-medium mb-1.5">New portal password</label>
                    <input type="password" name="portal_password" autocomplete="new-password" minlength="8" maxlength="72" placeholder="Leave blank to keep current password" class="w-full rounded-lg dark:bg-gray-900 text-sm">
                </div>
            @endif
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Router <span class="text-rose-500">*</span></label>
                <select name="router_id" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    @foreach($routers as $router)<option value="{{ $router->id }}" @selected(old('router_id', $customer->router_id) == $router->id)>{{ $router->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Package <span class="text-rose-500">*</span></label>
                <select name="package_id" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    @foreach($packages as $package)
                        <option value="{{ $package->id }}" @selected(old('package_id', $customer->package_id) == $package->id)>{{ $package->name }} (৳{{ number_format($package->monthly_price, 0) }}) @if(!$package->routerProfile)⚠ orphaned @endif</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Zone</label>
                <select name="zone_id" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— None —</option>
                    @foreach($zones as $zone)<option value="{{ $zone->id }}" @selected(old('zone_id', $customer->zone_id) == $zone->id)>{{ $zone->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Reseller</label>
                <select name="reseller_id" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— Direct customer —</option>
                    @foreach($resellers as $reseller)<option value="{{ $reseller->id }}" @selected(old('reseller_id', $customer->reseller_id) == $reseller->id)>{{ $reseller->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">OLT Device</label>
                <select name="olt_id" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— None —</option>
                    @foreach($olts as $olt)<option value="{{ $olt->id }}" @selected(old('olt_id', $customer->olt_id) == $olt->id)>{{ $olt->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">PON Port</label>
                <input type="text" name="pon_port" value="{{ old('pon_port', $customer->pon_port) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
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
                <input type="number" name="monthly_bill" value="{{ old('monthly_bill', $customer->monthly_bill) }}" min="0" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Installation Charge (BDT)</label>
                <input type="number" name="installation_charge" value="{{ old('installation_charge', $customer->installation_charge) }}" min="0" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Previous Due (BDT)</label>
                <input type="number" name="previous_due" value="{{ old('previous_due', $customer->previous_due) }}" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Expiration Date</label>
                <input type="date" name="expiration_date" value="{{ old('expiration_date', $customer->expiration_date?->toDateString()) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="font-semibold text-gray-900 dark:text-white mb-4">Technical / Notes</h2>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">MAC Address</label>
                <input type="text" id="mac-address" name="mac_address" value="{{ old('mac_address', $customer->mac_address) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm font-mono">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Static IP</label>
                <input type="text" name="static_ip" value="{{ old('static_ip', $customer->static_ip) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm font-mono">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">ONU Serial</label>
                <input type="text" name="onu_serial" value="{{ old('onu_serial', $customer->onu_serial) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm font-mono">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Notes</label>
                <textarea name="notes" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">{{ old('notes', $customer->notes) }}</textarea>
            </div>
        </div>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-sky-600 text-white text-sm font-medium rounded-lg hover:bg-sky-700"><i data-lucide="save" class="w-4 h-4"></i>Update Customer</button>
        <a href="{{ route('admin.customers.show', $customer) }}" class="text-sm text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">Cancel</a>
    </div>
</form>
@endsection
