@extends('layouts.app')
@section('title', 'Customers')

@section('content')
@include('admin.partials._page-header', ['title' => $pending ? 'Pending Accounts' : 'All Accounts', 'subtitle' => 'PPPoE & Hotspot subscribers', 'createRoute' => 'admin.customers.create', 'createLabel' => 'Add Customer'])

{{-- Tabs --}}
<div class="flex gap-1 overflow-x-auto pb-1 mb-4">
    @php
        $tabs = [
            '' => ['All', $counts['all'] ?? null],
            'active' => ['Active', null], 'online' => ['Online', null], 'expired' => ['Expired', null],
            'suspended' => ['Suspended', null], 'left' => ['Left', null], 'due' => ['Due', null], 'upcoming' => ['Expiring Soon', null],
        ];
    @endphp
    @foreach($tabs as $key => $meta)
        <a href="{{ route('admin.customers.index', array_merge(request()->except('status'), ['tab' => $key ?: null, 'page' => null])) }}"
           class="px-3.5 py-2 rounded-lg text-sm font-medium whitespace-nowrap {{ (request('tab') ?? '') === $key ? 'bg-sky-600 text-white' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700' }}">
            {{ $meta[0] }}
        </a>
    @endforeach
</div>

{{-- Filters --}}
<form method="GET" action="{{ route('admin.customers.index') }}" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3 mb-4 flex flex-wrap items-center gap-2">
    @if(request('tab'))<input type="hidden" name="tab" value="{{ request('tab') }}">@endif
    <div class="relative flex-1 min-w-48">
        <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, ID, PPPoE user, phone…" class="w-full pl-9 pr-3 py-2 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
    </div>
    <select name="router_id" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm py-2">
        <option value="">All Routers</option>
        @foreach($routers as $router)<option value="{{ $router->id }}" @selected(request('router_id') == $router->id)>{{ $router->name }}</option>@endforeach
    </select>
    <select name="package_id" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm py-2">
        <option value="">All Packages</option>
        @foreach($packages as $package)<option value="{{ $package->id }}" @selected(request('package_id') == $package->id)>{{ $package->name }}</option>@endforeach
    </select>
    <select name="zone_id" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm py-2">
        <option value="">All Zones</option>
        @foreach($zones as $zone)<option value="{{ $zone->id }}" @selected(request('zone_id') == $zone->id)>{{ $zone->name }}</option>@endforeach
    </select>
    <select name="status" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm py-2">
        <option value="">All Status</option>
        @foreach(['active','online','offline','expired','suspended','disabled','left','pending_activation'] as $s)
            <option value="{{ $s }}" @selected(request('status') === $s || ($pending && $s === 'pending_activation'))>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
        @endforeach
    </select>
    @foreach(['reseller_id'=>['POP in-charge',$resellers], 'sub_zone_id'=>['Sub zone',$subZones]] as $key=>[$caption,$options])
    <select name="{{ $key }}" aria-label="{{ $caption }}" class="rounded-lg dark:bg-gray-900 text-sm py-2"><option value="">{{ $caption }}</option>
        @foreach($options as $option)<option value="{{ $option->id }}" @selected(request($key)==$option->id)>{{ $option->name }}</option>@endforeach
    </select>
    @endforeach
    <select name="connection_type" aria-label="Protocol" class="rounded-lg dark:bg-gray-900 text-sm py-2"><option value="">All protocols</option>@foreach(['pppoe','hotspot'] as $type)<option value="{{ $type }}" @selected(request('connection_type')===$type)>{{ strtoupper($type) }}</option>@endforeach</select>
    @foreach(['expiry_from'=>'Expiry from','expiry_to'=>'Expiry to','join_from'=>'Joined from','join_to'=>'Joined to'] as $key=>$caption)
    <label class="text-xs">{{ $caption }} <input type="date" name="{{ $key }}" value="{{ request($key) }}" class="rounded-lg dark:bg-gray-900"></label>
    @endforeach
    <button type="submit" class="px-4 py-2 rounded-lg bg-gray-800 dark:bg-gray-700 text-white text-sm font-medium hover:bg-gray-700">Filter</button>
    <a href="{{ route('admin.customers.export', request()->query()) }}" class="px-3 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-sm text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700"><i data-lucide="download" class="w-4 h-4 inline"></i> Excel</a>
</form>

@if($pending && $customers->count())
<form id="bulkRenew" action="{{ route('admin.customers.renew-pending') }}" method="post" onsubmit="return confirm('Recharge selected accounts for one month?')">@csrf
<button disabled id="renewBtn" class="mb-3 rounded-lg bg-emerald-700 px-4 py-2 text-white disabled:opacity-50">Bulk Renew</button></form>
@endif
<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    @if($customers->isEmpty())
        @include('admin.partials._empty', ['message' => 'No customers found', 'icon' => 'users', 'action' => route('admin.customers.create'), 'actionLabel' => 'Add Customer'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    @if($pending)<th><input type="checkbox" id="selectPage" aria-label="Select page"></th>@endif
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
                            @if($pending)<td><input form="bulkRenew" type="checkbox" name="ids[]" value="{{ $customer->id }}" aria-label="Select {{ $customer->full_name }}"></td>@endif
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="font-medium text-gray-900 dark:text-white hover:text-sky-600">{{ $customer->full_name }}</a>
                                <p class="text-xs text-gray-500">{{ $customer->customer_id }}</p>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $customer->pppoe_username }}</td>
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
                                {{ $pending ? 'Awaiting renewal' : $customer->expiration_date?->format('d M Y') }}
                                @if(!$pending && $customer->days_remaining !== null && $customer->days_remaining <= 3 && $customer->days_remaining >= 0)
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">{{ $customer->days_remaining }}d</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @php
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
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $statusStyles[$customer->status] ?? '' }}">{{ ucfirst(str_replace('_', ' ', $customer->status)) }}</span>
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
const rowsToRenew = [...document.querySelectorAll('input[form="bulkRenew"]')];
const selectPage = document.getElementById('selectPage');
function updateSelection() {
    const count = rowsToRenew.filter(row => row.checked).length;
    document.getElementById('renewBtn').disabled = !count;
    selectPage.checked = count === rowsToRenew.length;
    selectPage.indeterminate = !!count && !selectPage.checked;
}
selectPage?.addEventListener('change', () => {
    rowsToRenew.forEach(row => row.checked = selectPage.checked);
    updateSelection();
});
rowsToRenew.forEach(row => row.addEventListener('change', updateSelection));
</script>
@endpush
