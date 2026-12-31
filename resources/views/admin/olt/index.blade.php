@extends('layouts.app')
@section('title', 'OLT Devices')

@section('content')
@include('admin.partials._page-header', ['title' => 'OLT Devices', 'subtitle' => 'SNMP monitoring & PON port management', 'createRoute' => 'admin.olt.create', 'createLabel' => 'Add OLT', 'buttons' => [['route' => route('admin.onu.index'), 'label' => 'All ONUs', 'icon' => 'server']]])

@if(session('port_check_results'))
    <div class="mb-4 grid gap-2 sm:grid-cols-2">
        @foreach(session('port_check_results') as $result)
            <div class="rounded-lg border px-4 py-3 text-sm {{ $result['open'] ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-300' : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/30 dark:text-rose-300' }}">
                {{ $result['service'] }} : {{ $result['port'] }} — {{ $result['message'] }}
            </div>
        @endforeach
    </div>
@endif
@include('admin.partials._olt-sync-result')

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    @if($olts->isEmpty())
        @include('admin.partials._empty', ['message' => 'No OLT devices added yet', 'icon' => 'server', 'action' => route('admin.olt.create'), 'actionLabel' => 'Add OLT'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-3 font-medium">OLT Device</th>
                    <th class="text-left px-4 py-3 font-medium">Host / Port</th>
                    <th class="text-left px-4 py-3 font-medium">Web / Telnet</th>
                    <th class="text-left px-4 py-3 font-medium">Brand / Model</th>
                    <th class="text-left px-4 py-3 font-medium">Zone</th>
                    <th class="text-right px-4 py-3 font-medium">ONUs</th>
                    <th class="text-left px-4 py-3 font-medium">Status</th>
                    <th class="text-left px-4 py-3 font-medium">Last Sync</th>
                    <th class="text-right px-4 py-3 font-medium">Actions</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($olts as $olt)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-3 font-medium text-gray-900 dark:text-white"><a href="{{ route('admin.olt.show', $olt) }}" class="hover:text-sky-600">{{ $olt->name }}</a></td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ $olt->host }}:{{ $olt->snmp_port }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500"><span class="font-semibold text-sky-600">{{ strtoupper($olt->connection_protocol) }}</span><br>{{ strtoupper($olt->web_protocol) }} {{ $olt->web_port }} / Telnet {{ $olt->telnet_port }}</td>
                            <td class="px-4 py-3 text-xs">{{ $olt->brand }} {{ $olt->model }}</td>
                            <td class="px-4 py-3 text-xs">{{ $olt->zone->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-right font-medium">{{ $olt->onus_count }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $olt->is_online ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-gray-100 text-gray-500' }}">{{ $olt->is_online ? 'Online' : 'Offline' }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ $olt->last_connected_at?->format('Y-m-d H:i:s') ?? 'Never' }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('admin.olt.check-ports', $olt) }}" class="inline-block">
                                    @csrf
                                    <button type="submit" title="Check Web, Telnet and SNMP connections" class="p-2 rounded-md text-amber-500 hover:text-amber-700 hover:bg-amber-50 dark:hover:bg-gray-700"><i data-lucide="network" class="w-4 h-4"></i></button>
                                </form>
                                <form method="POST" action="{{ route('admin.olt.sync-onus', $olt) }}" class="inline-block" onsubmit="return confirm('Re-check ONUs from this OLT now?')">
                                    @csrf
                                    <button type="submit" title="Sync ONUs from the OLT (Telnet re-check)" class="p-2 rounded-md text-emerald-500 hover:text-emerald-700 hover:bg-emerald-50 dark:hover:bg-gray-700"><i data-lucide="refresh-cw" class="w-4 h-4"></i></button>
                                </form>
                                <a href="{{ route('admin.olt.show', $olt) }}" title="OLT and ONU details" class="p-2 rounded-md text-sky-500 hover:text-sky-700 hover:bg-sky-50 dark:hover:bg-gray-700 inline-block"><i data-lucide="list" class="w-4 h-4"></i></a>
                                <a href="{{ route('admin.olt.edit', $olt) }}" class="p-2 rounded-md text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 inline-block"><i data-lucide="pencil" class="w-4 h-4"></i></a>
                                <form method="POST" action="{{ route('admin.olt.destroy', $olt) }}" class="inline-block" onsubmit="return confirm('Delete this OLT? Deletion is blocked while it has registered ONUs.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Delete OLT" class="p-2 rounded-md text-rose-500 hover:text-rose-700 hover:bg-rose-50 dark:hover:bg-gray-700"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">{{ $olts->links() }}</div>
    @endif
</div>
@endsection
