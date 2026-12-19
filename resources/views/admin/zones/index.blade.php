@extends('layouts.app')
@section('title', 'Zones')

@section('content')
@include('admin.partials._page-header', ['title' => 'Zones', 'subtitle' => 'Service areas, branches & sub-zones', 'createRoute' => 'admin.zones.create', 'createLabel' => 'Add Zone'])

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    @if($zones->isEmpty())
        @include('admin.partials._empty', ['message' => 'No zones yet', 'icon' => 'map', 'action' => route('admin.zones.create'), 'actionLabel' => 'Add Zone'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-3 font-medium">Zone</th>
                    <th class="text-left px-4 py-3 font-medium">Bengali Name</th>
                    <th class="text-right px-4 py-3 font-medium">Branches</th>
                    <th class="text-right px-4 py-3 font-medium">Customers</th>
                    <th class="text-left px-4 py-3 font-medium">Status</th>
                    <th class="text-right px-4 py-3 font-medium">Actions</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($zones as $zone)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.zones.show', $zone) }}" class="font-medium text-gray-900 dark:text-white hover:text-sky-600">{{ $zone->name }}</a>
                                <p class="text-xs text-gray-500">{{ \Illuminate\Support\Str::limit($zone->description, 60) }}</p>
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $zone->name_bn ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">{{ $zone->branches_count }}</td>
                            <td class="px-4 py-3 text-right">{{ $zone->customers_count }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $zone->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-gray-100 text-gray-500' }}">{{ $zone->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.zones.edit', $zone) }}" class="p-2 rounded-md text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700"><i data-lucide="pencil" class="w-4 h-4"></i></a>
                                    <form method="POST" action="{{ route('admin.zones.destroy', $zone) }}" onsubmit="return confirm('Delete zone {{ $zone->name }}?')">
                                        @csrf @method('DELETE')
                                        <button class="p-2 rounded-md text-gray-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/10"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">{{ $zones->links() }}</div>
    @endif
</div>
@endsection
