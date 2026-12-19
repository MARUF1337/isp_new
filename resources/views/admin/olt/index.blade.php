@extends('layouts.app')
@section('title', 'OLT Devices')

@section('content')
@include('admin.partials._page-header', ['title' => 'OLT Devices', 'subtitle' => 'SNMP monitoring & PON port management', 'createRoute' => 'admin.olt.create', 'createLabel' => 'Add OLT', 'buttons' => [['route' => route('admin.onu.index'), 'label' => 'All ONUs', 'icon' => 'server']]])

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    @if($olts->isEmpty())
        @include('admin.partials._empty', ['message' => 'No OLT devices added yet', 'icon' => 'server', 'action' => route('admin.olt.create'), 'actionLabel' => 'Add OLT'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-3 font-medium">OLT Device</th>
                    <th class="text-left px-4 py-3 font-medium">Host / Port</th>
                    <th class="text-left px-4 py-3 font-medium">Brand / Model</th>
                    <th class="text-left px-4 py-3 font-medium">Zone</th>
                    <th class="text-right px-4 py-3 font-medium">ONUs</th>
                    <th class="text-left px-4 py-3 font-medium">Status</th>
                    <th class="text-right px-4 py-3 font-medium">Actions</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($olts as $olt)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-3 font-medium text-gray-900 dark:text-white"><a href="{{ route('admin.olt.show', $olt) }}" class="hover:text-sky-600">{{ $olt->name }}</a></td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ $olt->host }}:{{ $olt->snmp_port }}</td>
                            <td class="px-4 py-3 text-xs">{{ $olt->brand }} {{ $olt->model }}</td>
                            <td class="px-4 py-3 text-xs">{{ $olt->zone->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-right font-medium">{{ $olt->onus_count }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $olt->is_online ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-gray-100 text-gray-500' }}">{{ $olt->is_online ? 'Online' : 'Offline' }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.olt.edit', $olt) }}" class="p-2 rounded-md text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 inline-block"><i data-lucide="pencil" class="w-4 h-4"></i></a>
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
