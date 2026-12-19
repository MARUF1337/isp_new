@extends('layouts.app')
@section('title', 'DHCP Leases: ' . $router->name)

@section('content')
@include('admin.partials._page-header', ['title' => 'DHCP Leases', 'subtitle' => $router->name . ' · ' . count($leases) . ' leases'])

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    @if(empty($leases))
        @include('admin.partials._empty', ['message' => 'No DHCP leases'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-2.5 font-medium">Host Name</th>
                    <th class="text-left px-4 py-2.5 font-medium">IP Address</th>
                    <th class="text-left px-4 py-2.5 font-medium">MAC Address</th>
                    <th class="text-left px-4 py-2.5 font-medium">Status</th>
                    <th class="text-left px-4 py-2.5 font-medium">Server</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($leases as $l)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-2.5 font-medium text-gray-900 dark:text-white">{{ $l['host-name'] ?? '—' }}</td>
                            <td class="px-4 py-2.5">{{ $l['address'] ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-xs text-gray-500 font-mono">{{ $l['mac-address'] ?? '—' }}</td>
                            <td class="px-4 py-2.5">
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ ($l['status'] ?? '') === 'bound' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400' }}">
                                    {{ $l['status'] ?? 'unknown' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-xs">{{ $l['server'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
