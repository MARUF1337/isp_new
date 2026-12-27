@extends('layouts.app')
@section('title', 'All ONUs')

@section('content')
@include('admin.partials._page-header', ['title' => 'All ONUs', 'subtitle' => 'Cross-OLT ONU management'])

<form method="GET" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3 mb-4 flex flex-wrap items-end gap-2">
    <div class="relative flex-1 min-w-48">
        <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Serial, PON, ONU ID…" class="w-full pl-9 pr-3 py-2 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
    </div>
    <select name="olt_id" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm py-2">
        <option value="">All OLTs</option>
        @foreach($olts as $olt)<option value="{{ $olt->id }}" @selected(request('olt_id') == $olt->id)>{{ $olt->name }}</option>@endforeach
    </select>
    <label class="inline-flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300 px-2">
        <input type="checkbox" name="offline" value="1" @checked(request('offline')) class="rounded border-gray-300 text-sky-600"> Show offline only
    </label>
    <button class="px-4 py-2 rounded-lg bg-gray-800 dark:bg-gray-700 text-white text-sm font-medium hover:bg-gray-700">Filter</button>
</form>

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    @if($onus->isEmpty())
        @include('admin.partials._empty', ['message' => 'No ONUs found'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-2.5 font-medium">Serial Number</th>
                    <th class="text-left px-4 py-2.5 font-medium">OLT</th>
                    <th class="text-left px-4 py-2.5 font-medium">PON / ONU ID</th>
                    <th class="text-left px-4 py-2.5 font-medium">Customer</th>
                    <th class="text-left px-4 py-2.5 font-medium">IP / MAC</th>
                    <th class="text-left px-4 py-2.5 font-medium">RX / TX (dBm)</th>
                    <th class="text-left px-4 py-2.5 font-medium">Distance</th>
                    <th class="text-left px-4 py-2.5 font-medium">Status</th>
                    <th class="text-left px-4 py-2.5 font-medium">Last Seen</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($onus as $onu)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $onu->serial_number }}</td>
                            <td class="px-4 py-2.5 text-xs">{{ $onu->olt->name ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-xs">{{ $onu->pon_port }} / {{ $onu->onu_id }}</td>
                            <td class="px-4 py-2.5">
                                @if($onu->customer)
                                    <a href="{{ route('admin.customers.show', $onu->customer) }}" class="text-sky-600 hover:underline text-xs">{{ $onu->customer->full_name }}</a>
                                @else <span class="text-gray-400 text-xs">Unassigned</span> @endif
                            </td>
                            <td class="px-4 py-2.5 text-xs font-mono">
                                {{ $onu->ip_address ?? '—' }} / {{ $onu->mac_address ?? '—' }}
                            </td>
                            <td class="px-4 py-2.5 text-xs text-gray-500">
                                {{ $onu->rx_power ?? '—' }} / {{ $onu->tx_power ?? '—' }}
                            </td>
                            <td class="px-4 py-2.5 text-xs">{{ $onu->distance !== null ? number_format($onu->distance).' m' : '—' }}</td>
                            <td class="px-4 py-2.5">
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $onu->is_online ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-gray-100 text-gray-500' }}">{{ $onu->is_online ? 'Online' : 'Offline' }}</span>
                            </td>
                            <td class="px-4 py-2.5 text-xs">{{ $onu->last_online_at?->diffForHumans() ?? 'Never' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">{{ $onus->links() }}</div>
    @endif
</div>
@endsection
