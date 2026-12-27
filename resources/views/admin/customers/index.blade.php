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
    $showPasswords = auth()->user()->hasAnyRole(['admin', 'super-admin']);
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
#accounts-page {font-size:13px; white-space:nowrap; text-align:left}
#accounts-page :is(th,td) {padding:3px 7px; height:29px}
#accounts-page th {font-weight:600; height:34px}
#accounts-page tbody tr:nth-child(odd) {background-color:#94a3b812}
#accounts-page tbody tr:hover {background-color:#3985ed15}
#accounts-page .credential {white-space:pre; font-family:monospace; user-select:all}
#accounts-page .renew-link {background:#087fa0; color:white; padding:3px 6px; border-radius:3px; font-size:12px}
@media print {#accounts-page [data-private] {display:none}}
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
    <div class="overflow-hidden">
    @if($customers->isEmpty())
        @include('admin.partials._empty', ['message' => 'No customers found', 'icon' => 'users'])
    @else
        <div class="overflow-x-auto">
            <table id="accounts-page" class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th><input type="checkbox" id="selectPage" aria-label="Select page"></th>
                    <th>ID</th><th>C.ID</th>
                    @if($showPasswords)<th data-private>PPPoE Password</th>@endif
                    <th>Name</th><th>Mobile</th><th>Package</th><th>Protocol</th>
                    <th>Bill</th><th>Balance</th><th>Exp Date</th><th>L.Pay Date</th>
                    <th>B.Status</th><th>Act</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($customers as $customer)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td><input form="bulkRenew" type="checkbox" name="ids[]" value="{{ $customer->id }}" data-expiry="{{ $pending ? null : $customer->expiration_date?->toDateString() }}" aria-label="Select {{ $customer->full_name }}"></td>
                            <td>{{ $customer->customer_id ?: $customer->id }}</td>
                            <td class="px-4 py-3 font-mono text-xs"><a class="text-sky-600 hover:underline" href="{{ route('admin.customers.show', $customer) }}">{{ $customer->pppoe_username ?: $customer->customer_id }}</a></td>
                            @if($showPasswords)
                                <td data-private class="credential">{{ $customer->connection_type === 'pppoe' && filled($customer->pppoe_password) ? $customer->pppoe_password : '—' }}</td>
                            @endif
                            <td><a href="{{ route('admin.customers.show', $customer) }}">{{ $customer->full_name }}</a></td>
                            <td>{{ $customer->phone_primary }}</td>
                            <td>{{ $customer->package->name ?? '—' }}</td>
                            <td title="{{ $customer->router->name ?? '' }}">{{ $customer->connection_type }}</td>
                            <td>{{ number_format($customer->monthly_bill, 2) }}</td>
                            @php $balance = $customer->advance_balance - $customer->previous_due; @endphp
                            <td @class(['text-rose-600 font-semibold' => $balance < 0])>{{ number_format($balance, 2) }}</td>
                            <td>
                                {{ $pending ? 'Awaiting renewal' : ($customer->formattedExpiry('d/m/y') ?: '—') }}
                                @php $remaining = $customer->expiration_date ? (int) \Carbon\Carbon::parse($today)->diffInDays($customer->expiration_date, false) : null; @endphp
                                @if(!$pending && $customer->status !== 'suspended' && $remaining !== null && $remaining <= 3 && $remaining >= 0)
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">{{ $remaining }}d</span>
                                @endif
                            </td>
                            <td>{{ $customer->last_payment_date ? \Carbon\Carbon::parse($customer->last_payment_date)->format('d/m/y') : '—' }}</td>
                            <td>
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
                                @if(in_array($customer->status, \App\Services\Billing\FullMonth::PORTAL_STATUSES, true))
                                    <a class="renew-link" href="{{ route('admin.customers.renew-form', [$customer, 'special']) }}">Renew</a>
                                @endif
                            </td>
                            <td>
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.customers.show', $customer) }}" class="p-1 rounded-md text-gray-400 hover:text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-500/10" title="View"><i data-lucide="eye" class="w-4 h-4"></i></a>
                                    <a href="{{ route('admin.customers.edit', $customer) }}" class="p-1 rounded-md text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700" title="Edit"><i data-lucide="pencil" class="w-4 h-4"></i></a>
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
</section>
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
