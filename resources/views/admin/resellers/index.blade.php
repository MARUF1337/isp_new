@extends('layouts.app')
@section('title', 'Resellers')

@section('content')
@include('admin.partials._page-header', ['title' => 'Resellers', 'subtitle' => 'Sub-dealer network with commission tracking', 'createRoute' => 'admin.resellers.create', 'createLabel' => 'Add Reseller'])

<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    @include('admin.partials._stat-card', ['label' => 'Total Resellers', 'value' => $stats['total'], 'icon' => 'building-2', 'color' => 'violet'])
    @include('admin.partials._stat-card', ['label' => 'Active', 'value' => $stats['active'], 'icon' => 'check-circle', 'color' => 'green'])
    @include('admin.partials._stat-card', ['label' => 'Sales This Month', 'value' => '৳' . number_format($stats['sales_month'], 0), 'icon' => 'banknote', 'color' => 'blue'])
    @include('admin.partials._stat-card', ['label' => 'Commission This Month', 'value' => '৳' . number_format($stats['commission_month'], 0), 'icon' => 'percent', 'color' => 'amber'])
</div>

<form method="GET" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3 mb-4 flex gap-2">
    <div class="relative flex-1">
        <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, ID, phone…" class="w-full pl-9 pr-3 py-2 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
    </div>
    <button class="px-4 py-2 rounded-lg bg-gray-800 dark:bg-gray-700 text-white text-sm font-medium hover:bg-gray-700">Search</button>
</form>

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    @if($resellers->isEmpty())
        @include('admin.partials._empty', ['message' => 'No resellers yet', 'icon' => 'building-2', 'action' => route('admin.resellers.create'), 'actionLabel' => 'Add Reseller'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-3 font-medium">Reseller</th>
                    <th class="text-left px-4 py-3 font-medium">Phone</th>
                    <th class="text-left px-4 py-3 font-medium">Zone</th>
                    <th class="text-right px-4 py-3 font-medium">Commission %</th>
                    <th class="text-right px-4 py-3 font-medium">Customers</th>
                    <th class="text-right px-4 py-3 font-medium">Balance</th>
                    <th class="text-left px-4 py-3 font-medium">Status</th>
                    <th class="text-right px-4 py-3 font-medium">Actions</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($resellers as $reseller)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.resellers.show', $reseller) }}" class="font-medium text-gray-900 dark:text-white hover:text-sky-600">{{ $reseller->name }}</a>
                                <p class="text-xs text-gray-500">{{ $reseller->reseller_id }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $reseller->phone }}</td>
                            <td class="px-4 py-3 text-xs">{{ $reseller->zone->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">{{ $reseller->commission_percentage }}%</td>
                            <td class="px-4 py-3 text-right">{{ $reseller->customers_count }}</td>
                            <td class="px-4 py-3 text-right">৳{{ number_format($reseller->balance, 0) }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $reseller->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-gray-100 text-gray-500' }}">{{ $reseller->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.resellers.edit', $reseller) }}" class="p-2 rounded-md text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700"><i data-lucide="pencil" class="w-4 h-4"></i></a>
                                    <form method="POST" action="{{ route('admin.resellers.destroy', $reseller) }}" onsubmit="return confirm('Delete reseller {{ $reseller->name }}?')">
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
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">{{ $resellers->links() }}</div>
    @endif
</div>
@endsection
