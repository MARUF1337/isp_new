@extends('layouts.app')
@section('title', 'Customers')

@section('content')
@php
    $section = request('filter') ?: request('status');
    $title = match ($section) {
        'today' => "Today's Clients", 'expire-3' => 'Expire In 3 Days', 'expire-7' => 'Expire In 7 Days',
        'pending', 'pending_activation' => 'Pending Accounts', 'suspended' => 'Suspended Accounts',
        'active', 'expired', 'left' => ucfirst($section).' Accounts', default => 'All Accounts',
    };
    $today = \App\Models\Package::calendarNow()->toDateString();
@endphp
@include('admin.partials._page-header', ['title' => $title, 'subtitle' => 'PPPoE & Hotspot subscribers'])

@php
    $yesNo = [1 => 'Yes', 0 => 'No'];
    $statuses = ['active','online','offline','expired','suspended','disabled','left','pending_activation'];
    $fields = [
        'reseller_id' => ['POP in-charge', $resellers->pluck('name','id')],
        'connection_type' => ['Protocol', ['pppoe'=>'PPPoE','hotspot'=>'Hotspot']],
        'router_id' => ['Server', $routers->pluck('name','id')],
        'package_id' => ['Plan', $packages->pluck('name','id')],
        'status' => ['Status', collect($statuses)->mapWithKeys(fn($s) => [$s => ucfirst(str_replace('_',' ',$s))])],
        'zone_id' => ['Zone', $zones->pluck('name','id')],
        'sub_zone_id' => ['Sub zone', $subZones->pluck('name','id')],
        'cycle_type' => ['Cycle type', ['months'=>'Monthly','days'=>'Days']],
        'cycle_date' => ['Cycle date', array_combine(range(1,31),range(1,31))],
        'category' => ['Category', ['direct'=>'Direct','reseller'=>'Reseller']],
        'extended' => ['Extended', [1=>'Past billing date',0=>'On or before billing date']],
        'discounted' => ['Discounted', $yesNo],
        'expiry_from' => ['Exp date from', null], 'expiry_to' => ['Exp date to', null],
        'balance' => ['Balance', ['positive'=>'Positive','zero'=>'Zero','negative'=>'Negative']],
        'join_from' => ['Join date from', null], 'join_to' => ['Join date to', null],
        'payment_from' => ['Payment date from', null], 'payment_to' => ['Payment date to', null],
        'olt_id' => ['OLT', $olts->pluck('name','id')],
        'pon_port' => ['PON', $ports->combine($ports)],
        'onu' => ['ONU filter', [1=>'With serial',0=>'Without serial']],
    ];
@endphp
@push('styles')
<style>
.account-fields {
    display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); align-items:end;
    gap:16px clamp(16px,2.8vw,54px); margin:12px -14px 18px; padding:18px 2.5%;
    background:#f6f8fc; border:1px solid #e2e8f0; border-radius:9px;
}
.account-fields label {font-size:12px; text-transform:uppercase; font-weight:500; color:#526477; min-width:0}
.account-fields :is(input,select,button) {
    display:block; width:100%; min-width:0; height:35px; margin-top:5px;
    border:1px solid #46525e; border-radius:6px; padding:0 12px;
    background-color:#3b4651; color:#e2e8f0; color-scheme:dark; font-size:13px;
}
.account-fields select {padding-right:30px; text-overflow:ellipsis}
.account-fields button {background:#3182ed; border-color:#3182ed; color:white; font-weight:600}
.account-fields button:hover {background:#2563eb}
.account-tools :is(button,summary), .account-search a {
    display:inline-flex; align-items:center; justify-content:center; gap:4px; cursor:pointer;
    border:1px solid currentColor; border-radius:6px; padding:0 15px; height:38px; font-size:14px;
}
.account-tools summary::-webkit-details-marker {display:none}
.account-tools button:disabled {cursor:not-allowed}
.account-tools :is(button:enabled,summary):hover {background:color-mix(in srgb,currentColor 10%,transparent)}
.dark .account-tools :is(summary,[aria-controls]) {color:#4ed6aa}
.dark .account-tools [value="renew"] {color:#ffc542}
.dark .account-tools .sms-toggle {color:#46c2e6}
.account-search {display:flex; align-items:center; flex-wrap:wrap; gap:8px; padding-top:6px; border-top:1px solid #94a3b880; font-size:14px}
.account-search label {margin-left:auto; display:flex; align-items:center; gap:6px}
.account-search input {background:transparent; width:min(192px,50vw); height:34px; border:1px solid #94a3b8; border-radius:6px; font-size:14px}
@media(max-width:1550px){.account-fields{grid-template-columns:repeat(4,minmax(0,1fr)); gap:16px}}
@media(max-width:1024px){.account-fields{grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px}}
@media(max-width:375px){.account-fields{grid-template-columns:1fr}}
</style>
@endpush
<section class="mb-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-4" x-data="{ filters:false, count:0 }" @selection.window="count=$event.detail">
    @include('admin.customers._renew-dialog')
    <form id="bulkRenew" method="post" action="{{ route('admin.customers.bulk') }}">
        @csrf
        <input type="hidden" name="batch" value="{{ Str::uuid() }}">
        <div class="account-tools flex flex-wrap items-center gap-2">
            <button type="button" @click="filters=!filters" aria-controls="account-filters" :aria-expanded="filters" class="text-emerald-600"><i data-lucide="filter" class="w-4 h-4"></i> Filter</button>
            <button type="button" value="renew" id="openRenew" class="text-amber-600"><i data-lucide="check-check" class="w-4 h-4"></i> Bulk Renew</button>
            <button type="button" id="openSms" data-url="{{ route('admin.customers.sms') }}" class="sms-toggle text-sky-600"><i data-lucide="message-square" class="w-4 h-4"></i> Bulk SMS</button>
            <button type="button" class="text-emerald-600" @click="document.getElementById('moreActions').showModal()">More <i data-lucide="chevron-down" class="w-4 h-4"></i></button>
            <span x-cloak x-show="count" class="text-xs" x-text="count+' selected'"></span>
        </div>

        @include('admin.customers._more-actions')
    </form>
    <form method="get" action="{{ route('admin.customers.index') }}" class="mt-4">
        @foreach(request()->only('tab','rows','filter') as $key => $value)
            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
        @endforeach
        <div id="account-filters" class="account-fields" x-show="filters" x-cloak x-transition.opacity.duration.150ms>
            @foreach($fields as $key=>[$label,$options])
                <label>{{ $label }}
                    @if(is_null($options))
                        <input type="date" name="{{ $key }}" value="{{ request($key) }}">
                    @else
                        <select name="{{ $key }}">
                            <option value="">All</option>
                            @foreach($options as $value=>$caption)
                                <option value="{{ $value }}" @selected((string)request($key) === (string)$value || ($pending && $key==='status' && $value==='pending_activation'))>{{ $caption }}</option>
                            @endforeach
                        </select>
                    @endif
                </label>
            @endforeach
            <button type="submit">Search</button>
        </div>
        <div class="account-search">
            @include('admin.customers._page-tools')
            <a href="{{ route('admin.customers.index', request()->only('status','filter','rows','tab')) }}">Reset</a>
            <label>Search: <input type="search" name="search" value="{{ request('search') }}" enterkeyhint="search"></label>
        </div>
    </form>
</section>
<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    @if($customers->isEmpty())
        @include('admin.partials._empty', ['message' => 'No customers found', 'icon' => 'users'])
    @else
        <div class="overflow-x-auto">
            <table id="accounts-page" class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th><input type="checkbox" id="selectPage" aria-label="Select page"></th>
                    <th class="text-left px-4 py-3 font-medium">Customer</th>
                    <th class="text-left px-4 py-3 font-medium">PPPoE User</th>
                    <th class="text-left px-4 py-3 font-medium">Package</th>
                    <th class="text-left px-4 py-3 font-medium">Router</th>
                    <th class="text-left px-4 py-3 font-medium">Phone</th>
                    <th class="text-left px-4 py-3 font-medium">Monthly</th>
                    <th class="text-left px-4 py-3 font-medium">Due</th>
                    <th>Protocol</th><th>Last payment</th><th class="text-left px-4 py-3 font-medium">Expires</th>
                    <th class="text-left px-4 py-3 font-medium">Status</th>
                    <th class="text-right px-4 py-3 font-medium">Actions</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($customers as $customer)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td><input form="bulkRenew" type="checkbox" name="ids[]" value="{{ $customer->id }}" data-expiry="{{ $pending ? null : $customer->expiration_date?->toDateString() }}" aria-label="Select {{ $customer->full_name }}"></td>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="font-medium text-gray-900 dark:text-white hover:text-sky-600">{{ $customer->full_name }}</a>
                                <p class="text-xs text-gray-500">{{ $customer->customer_id }}</p>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs"><a class="text-sky-600 hover:underline" href="{{ route('admin.customers.show', $customer) }}">{{ $customer->pppoe_username ?: $customer->customer_id }}</a></td>
                            <td class="px-4 py-3">{{ $customer->package->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ $customer->router->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $customer->phone_primary }}</td>
                            <td class="px-4 py-3">৳{{ number_format($customer->monthly_bill, 0) }}</td>
                            <td class="px-4 py-3">
                                @if($customer->previous_due > 0)
                                    <span class="text-rose-600 font-semibold">৳{{ number_format($customer->previous_due, 0) }}</span>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                            <td>{{ strtoupper($customer->connection_type) }}</td><td>{{ $customer->last_payment_date }}</td><td class="px-4 py-3 text-xs">
                                {{ $pending ? 'Awaiting renewal' : $customer->formattedExpiry('d M Y') }}
                                @php $remaining = $customer->expiration_date ? (int) \Carbon\Carbon::parse($today)->diffInDays($customer->expiration_date, false) : null; @endphp
                                @if(!$pending && $customer->status !== 'suspended' && $remaining !== null && $remaining <= 3 && $remaining >= 0)
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">{{ $remaining }}d</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @php
                                    $displayStatus = \App\Support\BillingAccounts::displayStatus($customer, $today);
                                    $statusStyles = [
                                        'active' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400',
                                        'online' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400',
                                        'offline' => 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400',
                                        'expired' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400',
                                        'suspended' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400',
                                        'disabled' => 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400',
                                        'left' => 'bg-gray-100 text-gray-400 dark:bg-gray-700 dark:text-gray-500',
                                        'pending_activation' => 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-400',
                                    ];
                                @endphp
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $statusStyles[$displayStatus] ?? '' }}">{{ $displayStatus === 'suspended' ? 'Expired (Suspended)' : ucfirst(str_replace('_', ' ', $displayStatus)) }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.customers.show', $customer) }}" class="p-2 rounded-md text-gray-400 hover:text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-500/10" title="View"><i data-lucide="eye" class="w-4 h-4"></i></a>
                                    <a href="{{ route('admin.customers.edit', $customer) }}" class="p-2 rounded-md text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700" title="Edit"><i data-lucide="pencil" class="w-4 h-4"></i></a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">{{ $customers->links() }}</div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.getElementById('openSms')?.addEventListener('click', event => {
    const selected = rowsToRenew.filter(row => row.checked);
    if (!selected.length) return alert('Must select more than 1');
    if (selected.length > 25) return alert('Select up to 25 accounts.');
    const url = new URL(event.currentTarget.dataset.url);
    selected.forEach(row => url.searchParams.append('ids[]', row.value));
    window.location.assign(url);
});
const rowsToRenew = [...document.querySelectorAll('input[form="bulkRenew"]')];
const selectPage = document.getElementById('selectPage');
function updateSelection() {
    const count = rowsToRenew.filter(row => row.checked).length;
    window.dispatchEvent(new CustomEvent('selection', {detail: count}));
    selectPage.checked = count === rowsToRenew.length;
    selectPage.indeterminate = !!count && !selectPage.checked;
}
selectPage?.addEventListener('change', () => {
    rowsToRenew.forEach(row => row.checked = selectPage.checked);
    updateSelection();
});
rowsToRenew.forEach(row => row.addEventListener('change', updateSelection));
document.getElementById('bulkRenew').addEventListener('submit', event => {
    const selected = rowsToRenew.filter(row => row.checked);
    if (!selected.length) { event.preventDefault(); alert('Must select more than 1'); return; }
    const prompt = event.submitter?.textContent.trim() + ' for ' + selected.length + ' accounts?';
    if (!event.submitter?.value || !confirm(prompt)) event.preventDefault();
});

const renewal = document.getElementById('renewal');
document.getElementById('openRenew').addEventListener('click', () => {
    const selected = rowsToRenew.filter(row => row.checked);
    if (!selected.length || selected.length >= 500) {
        alert('Select at least 1 and fewer than 500 accounts.');
        return;
    }
    const starts = selected.map(row => row.dataset.expiry > renewal.dataset.today ? row.dataset.expiry : renewal.dataset.today);
    renewal.querySelector('.renew-ids').replaceChildren(...selected.map(row => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'ids[]';
        input.value = row.value;
        return input;
    }));
    renewal.dispatchEvent(new CustomEvent('prepare', {detail: [...new Set(starts)].sort()}));
    renewal.showModal();
});
</script>
@endpush
