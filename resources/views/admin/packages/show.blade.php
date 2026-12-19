@extends('layouts.app')
@section('title', $package->name)

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div class="flex items-center gap-3">
        <div class="rounded-xl bg-sky-50 dark:bg-sky-500/10 p-3"><i data-lucide="package" class="w-6 h-6 text-sky-600 dark:text-sky-400"></i></div>
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $package->name }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ $package->router->name ?? '—' }} · profile <span class="font-mono">{{ $package->routerProfile->name ?? 'ORPHANED' }}</span> · {{ strtoupper($package->connection_type) }}
            </p>
        </div>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('admin.packages.edit', $package) }}" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-sky-600 text-white hover:bg-sky-700"><i data-lucide="pencil" class="w-4 h-4"></i>Edit</a>
    </div>
</div>

<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    @include('admin.partials._stat-card', ['label' => 'Monthly Price', 'value' => '৳' . number_format($package->monthly_price, 0), 'icon' => 'banknote', 'color' => 'green'])
    @include('admin.partials._stat-card', ['label' => 'Speed', 'value' => number_format($package->download_speed / 1000, 0) . 'M / ' . number_format($package->upload_speed / 1000, 0) . 'M', 'icon' => 'gauge', 'color' => 'blue'])
    @include('admin.partials._stat-card', ['label' => 'Validity', 'value' => $package->validity . ' ' . $package->validity_unit, 'icon' => 'calendar', 'color' => 'amber'])
    @include('admin.partials._stat-card', ['label' => 'Customers', 'value' => $package->customers_count, 'icon' => 'users', 'color' => 'violet'])
</div>

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    <div class="p-4 border-b border-gray-200 dark:border-gray-700"><h2 class="font-semibold text-gray-900 dark:text-white">Customers on this Package</h2></div>
    @if($customers->isEmpty())
        @include('admin.partials._empty', ['message' => 'No customers on this package yet'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-2.5 font-medium">Customer</th>
                    <th class="text-left px-4 py-2.5 font-medium">PPPoE User</th>
                    <th class="text-left px-4 py-2.5 font-medium">Status</th>
                    <th class="text-left px-4 py-2.5 font-medium">Expires</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($customers as $customer)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-2.5">
                                <a href="{{ route('admin.customers.show', $customer) }}" class="font-medium text-gray-900 dark:text-white hover:text-sky-600">{{ $customer->full_name }}</a>
                                <p class="text-xs text-gray-500">{{ $customer->customer_id }}</p>
                            </td>
                            <td class="px-4 py-2.5 font-mono text-xs">{{ $customer->pppoe_username }}</td>
                            <td class="px-4 py-2.5">{{ $customer->status }}</td>
                            <td class="px-4 py-2.5 text-xs">{{ $customer->expiration_date?->format('d M Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">{{ $customers->links() }}</div>
    @endif
</div>
@endsection
