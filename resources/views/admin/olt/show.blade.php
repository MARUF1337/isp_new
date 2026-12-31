@extends('layouts.app')
@section('title', $olt->name)

@section('content')
@include('admin.partials._page-header', ['title' => 'OLT: ' . $olt->name, 'subtitle' => $olt->host . ' · ' . $olt->onus_count . ' ONUs', 'buttons' => [['route' => route('admin.onu.index', ['olt_id' => $olt->id]), 'label' => 'All ONUs', 'icon' => 'server']]])
@include('admin.partials._olt-sync-result')

<form method="POST" action="{{ route('admin.olt.sync-onus', $olt) }}" class="mb-6"
      onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').classList.add('opacity-60');">
    @csrf
    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 shadow-sm">
        <i data-lucide="refresh-cw" class="w-4 h-4"></i> Sync ONUs (re-check)
    </button>
    <span class="ml-2 text-xs text-gray-500">Connects to the OLT over Telnet, auto-detects the brand and refreshes the ONU list.</span>
</form>

<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    @include('admin.partials._stat-card', ['label' => 'ONUs Registered', 'value' => $olt->onus_count, 'icon' => 'server', 'color' => 'blue'])
    @include('admin.partials._stat-card', ['label' => 'Online', 'value' => $olt->onus()->where('is_online', true)->count(), 'icon' => 'wifi', 'color' => 'green'])
    @include('admin.partials._stat-card', ['label' => 'Offline', 'value' => $olt->onus()->where('is_online', false)->count(), 'icon' => 'wifi-off', 'color' => 'red'])
    @include('admin.partials._stat-card', ['label' => 'Zone', 'value' => $olt->zone->name ?? 'None', 'icon' => 'map-pin', 'color' => 'slate'])
</div>

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 mb-6">
    <dl class="grid grid-cols-2 gap-x-8 gap-y-3 text-sm">
        <dt class="text-gray-500">Brand / Model</dt><dd class="font-medium">{{ $olt->brand }} {{ $olt->model }}</dd>
        <dt class="text-gray-500">Firmware</dt><dd>{{ $olt->firmware_version ?? '—' }}</dd>
        <dt class="text-gray-500">SNMP</dt><dd>{{ $olt->host }}:{{ $olt->snmp_port }} ({{ $olt->snmp_version }})</dd>
        <dt class="text-gray-500">Management Protocol</dt><dd>{{ strtoupper($olt->connection_protocol) }}</dd>
        <dt class="text-gray-500">PON Type</dt><dd class="font-medium">{{ strtoupper($olt->pon_type ?? 'gpon') }}</dd>
        <dt class="text-gray-500">Web</dt><dd>{{ strtoupper($olt->web_protocol) }}:{{ $olt->web_port }} · {{ $olt->web_username ? 'username set' : 'no username' }}{{ $olt->web_password ? ', password set' : '' }}</dd>
        <dt class="text-gray-500">Telnet</dt><dd>{{ $olt->host }}:{{ $olt->telnet_port }} · {{ $olt->telnet_username ? 'username set' : 'no username' }}{{ $olt->telnet_password ? ', password set' : '' }}</dd>
        <dt class="text-gray-500">SNMP Credentials</dt><dd>{{ $olt->snmp_version === '3' ? 'User: '.($olt->snmp_username ?: 'not set').' · '.($olt->snmp_security_level ?: 'security level not set') : ($olt->snmp_community ? 'Community configured' : 'Community not set') }}</dd>
        <dt class="text-gray-500">Location</dt><dd>{{ $olt->location ?? '—' }}</dd>
        <dt class="text-gray-500">Last Seen</dt><dd class="text-xs">{{ $olt->last_connected_at?->diffForHumans() ?? 'Never' }}</dd>
    </dl>
</div>

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
        <h2 class="font-semibold text-gray-900 dark:text-white">ONUs on this OLT</h2>
        <a href="{{ route('admin.onu.index', ['olt_id' => $olt->id]) }}" class="text-sm text-sky-600 hover:underline">View all ONUs</a>
    </div>
    @if($onus->isEmpty())
        @include('admin.partials._empty', ['message' => 'No ONUs registered on this OLT'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-2.5 font-medium">Serial</th>
                    <th class="text-left px-4 py-2.5 font-medium">PON / ONU ID</th>
                    <th class="text-left px-4 py-2.5 font-medium">Customer</th>
                    <th class="text-left px-4 py-2.5 font-medium">Phone</th>
                    <th class="text-left px-4 py-2.5 font-medium">IP / MAC</th>
                    <th class="text-left px-4 py-2.5 font-medium">RX / TX Power</th>
                    <th class="text-left px-4 py-2.5 font-medium">Distance</th>
                    <th class="text-left px-4 py-2.5 font-medium">Status</th>
                    <th class="text-left px-4 py-2.5 font-medium">Last Update</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($onus as $onu)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $onu->serial_number }}</td>
                            <td class="px-4 py-2.5 text-xs">{{ $onu->pon_port }} / {{ $onu->onu_id }}</td>
                            <td class="px-4 py-2.5">
                                @if($onu->customer)
                                    <a href="{{ route('admin.customers.show', $onu->customer) }}" class="text-sky-600 hover:underline text-xs">{{ $onu->customer->full_name }}<span class="block text-gray-400">{{ $onu->customer->customer_id }}</span></a>
                                @else <span class="text-gray-400 text-xs">—</span> @endif
                            </td>
                            <td class="px-4 py-2.5 text-xs">{{ $onu->customer?->phone_primary ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-xs font-mono">
                                {{ $onu->ip_address ?? '—' }} / {{ $onu->mac_address ?? '—' }}
                            </td>
                            <td class="px-4 py-2.5 text-xs text-gray-500">
                                RX {{ $onu->rx_power !== null ? $onu->rx_power.' dBm' : '—' }}<br>TX {{ $onu->tx_power !== null ? $onu->tx_power.' dBm' : '—' }}
                            </td>
                            <td class="px-4 py-2.5 text-xs">{{ $onu->distance !== null ? number_format($onu->distance).' m' : '—' }}</td>
                            <td class="px-4 py-2.5">
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $onu->is_online ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-gray-100 text-gray-500' }}">{{ $onu->is_online ? 'Online' : 'Offline' }}</span>
                            </td>
                            <td class="px-4 py-2.5 text-xs">{{ $onu->updated_at?->diffForHumans() ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">{{ $onus->links() }}</div>
    @endif
</div>
@endsection
