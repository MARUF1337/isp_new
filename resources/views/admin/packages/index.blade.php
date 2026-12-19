@extends('layouts.app')
@section('title', 'Packages')

@section('content')
@include('admin.partials._page-header', ['title' => 'Billing Packages', 'subtitle' => 'Each package maps to an existing MikroTik profile', 'createRoute' => 'admin.packages.create', 'createLabel' => 'New Package'])

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    @if($packages->isEmpty())
        @include('admin.partials._empty', ['message' => 'No packages yet. Create one by mapping an existing MikroTik profile.', 'icon' => 'package', 'action' => route('admin.packages.create'), 'actionLabel' => 'Create Package'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-3 font-medium">Package</th>
                    <th class="text-left px-4 py-3 font-medium">Router</th>
                    <th class="text-left px-4 py-3 font-medium">Profile</th>
                    <th class="text-left px-4 py-3 font-medium">Speed</th>
                    <th class="text-left px-4 py-3 font-medium">Price (BDT)</th>
                    <th class="text-left px-4 py-3 font-medium">Reseller</th>
                    <th class="text-left px-4 py-3 font-medium">Validity</th>
                    <th class="text-left px-4 py-3 font-medium">Customers</th>
                    <th class="text-left px-4 py-3 font-medium">Status</th>
                    <th class="text-right px-4 py-3 font-medium">Actions</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($packages as $package)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.packages.show', $package) }}" class="font-medium text-gray-900 dark:text-white hover:text-sky-600">{{ $package->name }}</a>
                                <span class="ml-1.5 px-1.5 py-0.5 rounded text-[10px] font-medium uppercase {{ $package->connection_type === 'pppoe' ? 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-400' : 'bg-violet-50 text-violet-700 dark:bg-violet-500/10 dark:text-violet-400' }}">{{ $package->connection_type }}</span>
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $package->router->name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                @if($package->routerProfile)
                                    <span class="inline-flex items-center gap-1 text-xs font-mono"><i data-lucide="layers" class="w-3 h-3"></i>{{ $package->routerProfile->name }}</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-xs font-medium bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400" title="Profile no longer exists on router">⚠ Orphaned</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ number_format($package->download_speed / 1000, 0) }}M / {{ number_format($package->upload_speed / 1000, 0) }}M</td>
                            <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">৳{{ number_format($package->monthly_price, 0) }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ $package->reseller_price ? '৳' . number_format($package->reseller_price, 0) : '—' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ $package->validity }} {{ $package->validity_unit }}</td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $package->customers_count }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $package->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400' }}">{{ $package->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <form method="POST" action="{{ route('admin.packages.toggle', $package) }}">
                                        @csrf
                                        <button type="submit" class="p-2 rounded-md {{ $package->is_active ? 'text-amber-500 hover:bg-amber-50 dark:hover:bg-amber-500/10' : 'text-emerald-500 hover:bg-emerald-50 dark:hover:bg-emerald-500/10' }}" title="{{ $package->is_active ? 'Deactivate' : 'Activate' }}">
                                            <i data-lucide="{{ $package->is_active ? 'pause' : 'play' }}" class="w-4 h-4"></i>
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.packages.edit', $package) }}" class="p-2 rounded-md text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700"><i data-lucide="pencil" class="w-4 h-4"></i></a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">{{ $packages->links() }}</div>
    @endif
</div>
@endsection
