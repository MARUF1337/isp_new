@extends('layouts.app')
@section('title', 'Edit: ' . $customer->full_name)

@section('content')
@include('admin.partials._page-header', ['title' => 'Edit: ' . $customer->full_name, 'subtitle' => $customer->customer_id . ' · ' . $customer->pppoe_username])

<style>
    .customer-edit-form { color-scheme: dark; }
    .customer-edit-form .edit-section { background: #26323e; border: 1px solid #3b4855; border-radius: .25rem; padding: 1rem; }
    .customer-edit-form .edit-section-title { color: #cbd5e1; font-size: .95rem; font-weight: 600; padding-bottom: .85rem; margin-bottom: 1rem; border-bottom: 1px solid #46515d; }
    .customer-edit-form .edit-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem .65rem; }
    .customer-edit-form .edit-field { min-width: 0; }
    .customer-edit-form .edit-field label { display: block; color: #aab7c4; font-size: .8rem; margin-bottom: .35rem; }
    .customer-edit-form input:not([type="checkbox"]):not([type="hidden"]), .customer-edit-form select, .customer-edit-form textarea { min-height: 2.35rem; padding: .5rem .65rem; border-radius: .15rem; border-color: #46515d; background-color: #34404c; color: #e2e8f0; box-shadow: none; }
    .customer-edit-form input::placeholder, .customer-edit-form textarea::placeholder { color: #82909e; }
    .customer-edit-form input:focus, .customer-edit-form select:focus, .customer-edit-form textarea:focus { border-color: #38bdf8; box-shadow: 0 0 0 2px rgb(56 189 248 / .16); }
    .customer-edit-form .edit-field-hint { color: #8996a3; font-size: .72rem; margin-top: .3rem; }
    .customer-edit-form .edit-checkbox { display: flex; align-items: center; gap: .45rem; color: #aab7c4; font-size: .78rem; margin-top: .45rem; }
    .customer-edit-form .edit-checkbox input { width: 1rem; height: 1rem; accent-color: #0ea5e9; }
    @media (max-width: 900px) { .customer-edit-form .edit-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 560px) { .customer-edit-form .edit-grid { grid-template-columns: 1fr; } .customer-edit-form .edit-section { padding: .85rem; } }
</style>

<form method="POST" action="{{ route('admin.customers.update', $customer) }}" class="customer-edit-form space-y-4">
    @csrf
    @method('PUT')

    <div class="edit-section">
        <h2 class="edit-section-title">Personal Information</h2>
        <div class="edit-grid">
            <div class="edit-field">
                <label>Full Name <span class="text-rose-500">*</span></label>
                <input type="text" name="full_name" value="{{ old('full_name', $customer->full_name) }}" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="edit-field">
                <label>Full Name (Bengali)</label>
                <input type="text" name="full_name_bn" value="{{ old('full_name_bn', $customer->full_name_bn) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="edit-field">
                <label>Primary Mobile <span class="text-rose-500">*</span></label>
                <input type="text" name="phone_primary" value="{{ old('phone_primary', $customer->phone_primary) }}" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="edit-field">
                <label>Secondary Mobile</label>
                <input type="text" name="phone_secondary" value="{{ old('phone_secondary', $customer->phone_secondary) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="edit-field">
                <label>Email</label>
                <input type="email" name="email" value="{{ old('email', $customer->email) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="edit-field">
                <label>Address</label>
                <input type="text" name="address" value="{{ old('address', $customer->address) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="edit-field">
                <label>District</label>
                <input type="text" name="district" value="{{ old('district', $customer->district) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="edit-field">
                <label>Upazila</label>
                <input type="text" name="upazila" value="{{ old('upazila', $customer->upazila) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
        </div>
    </div>

    <div class="edit-section">
        <h2 class="edit-section-title">Connection & Assignment</h2>
        <div class="edit-grid">
            <div class="edit-field">
                <label>PPPoE Username <span class="text-rose-500">*</span></label>
                <input type="text" name="pppoe_username" value="{{ old('pppoe_username', $customer->pppoe_username) }}" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm font-mono">
                <p class="edit-field-hint">Changing this re-provisions the router secret on next Activate/Update.</p>
            </div>
            <div class="edit-field">
                <label>PPPoE Password</label>
                <input type="text" name="pppoe_password" value="{{ old('pppoe_password', $customer->pppoe_password) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm font-mono">
                @if($customer->connection_type === 'pppoe')
                    <label class="edit-checkbox">
                        <input type="checkbox" name="sync_credentials" value="1">
                        Re-sync existing username and password to MikroTik
                    </label>
                @endif
            </div>
            @if(auth()->user()->hasAnyRole(['admin', 'super-admin']))
                <div class="edit-field">
                    <label>New portal password</label>
                    <input type="password" name="portal_password" autocomplete="new-password" minlength="8" maxlength="72" placeholder="Leave blank to keep current password" class="w-full rounded-lg dark:bg-gray-900 text-sm">
                </div>
            @endif
            <div class="edit-field">
                <label>Router <span class="text-rose-500">*</span></label>
                <select name="router_id" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    @foreach($routers as $router)<option value="{{ $router->id }}" @selected(old('router_id', $customer->router_id) == $router->id)>{{ $router->name }}</option>@endforeach
                </select>
            </div>
            <div class="edit-field">
                <label>Package <span class="text-rose-500">*</span></label>
                <select name="package_id" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    @foreach($packages as $package)
                        <option value="{{ $package->id }}" @selected(old('package_id', $customer->package_id) == $package->id)>{{ $package->name }} (৳{{ number_format($package->monthly_price, 0) }}) @if(!$package->routerProfile)⚠ orphaned @endif</option>
                    @endforeach
                </select>
            </div>
            <div class="edit-field">
                <label>Zone</label>
                <select name="zone_id" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— None —</option>
                    @foreach($zones as $zone)<option value="{{ $zone->id }}" @selected(old('zone_id', $customer->zone_id) == $zone->id)>{{ $zone->name }}</option>@endforeach
                </select>
            </div>
            <div class="edit-field">
                <label>Reseller</label>
                <select name="reseller_id" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— Direct customer —</option>
                    @foreach($resellers as $reseller)<option value="{{ $reseller->id }}" @selected(old('reseller_id', $customer->reseller_id) == $reseller->id)>{{ $reseller->name }}</option>@endforeach
                </select>
            </div>
            <div class="edit-field">
                <label>OLT Device</label>
                <select name="olt_id" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— None —</option>
                    @foreach($olts as $olt)<option value="{{ $olt->id }}" @selected(old('olt_id', $customer->olt_id) == $olt->id)>{{ $olt->name }}</option>@endforeach
                </select>
            </div>
            <div class="edit-field">
                <label>PON Port</label>
                <input type="text" name="pon_port" value="{{ old('pon_port', $customer->pon_port) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
        </div>
    </div>

    <div class="edit-section">
        <h2 class="edit-section-title">Billing</h2>
        <div class="edit-grid">
            <div class="edit-field">
                <label>Monthly Bill (BDT)</label>
                <input type="hidden" name="is_vip" value="0">
                <label class="edit-checkbox"><input type="checkbox" name="is_vip" value="1" @checked(old('is_vip', $customer->is_vip ?? false))> VIP</label>
                <input type="number" name="monthly_bill" value="{{ old('monthly_bill', $customer->monthly_bill) }}" min="0" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="edit-field">
                <label>Installation Charge (BDT)</label>
                <input type="number" name="installation_charge" value="{{ old('installation_charge', $customer->installation_charge) }}" min="0" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="edit-field">
                <label>Previous Due (BDT)</label>
                <input type="number" name="previous_due" value="{{ old('previous_due', $customer->previous_due) }}" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="edit-field">
                <label>Expiration Date</label>
                <input type="date" name="expiration_date" value="{{ old('expiration_date', $customer->expiration_date?->toDateString()) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
        </div>
    </div>

    <div class="edit-section">
        <h2 class="edit-section-title">Technical / Notes</h2>
        <div class="edit-grid">
            <div class="edit-field">
                <label>MAC Address</label>
                <input type="text" id="mac-address" name="mac_address" value="{{ old('mac_address', $customer->mac_address) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm font-mono">
            </div>
            <div class="edit-field">
                <label>Static IP</label>
                <input type="text" name="static_ip" value="{{ old('static_ip', $customer->static_ip) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm font-mono">
            </div>
            <div class="edit-field">
                <label>ONU Serial</label>
                <input type="text" name="onu_serial" value="{{ old('onu_serial', $customer->onu_serial) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm font-mono">
            </div>
            <div class="edit-field">
                <label>Notes</label>
                <textarea name="notes" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">{{ old('notes', $customer->notes) }}</textarea>
            </div>
        </div>
    </div>

    <div class="flex items-center gap-3 px-1">
        <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-sky-600 text-white text-sm font-medium rounded-lg hover:bg-sky-700"><i data-lucide="save" class="w-4 h-4"></i>Update Customer</button>
        <a href="{{ route('admin.customers.show', $customer) }}" class="text-sm text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">Cancel</a>
    </div>
</form>
@endsection
