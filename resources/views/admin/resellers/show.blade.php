@extends('layouts.app')
@section('title', $reseller->name)

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div class="flex items-center gap-3">
        <div class="rounded-xl bg-violet-50 dark:bg-violet-500/10 p-3"><i data-lucide="building-2" class="w-6 h-6 text-violet-600 dark:text-violet-400"></i></div>
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $reseller->name }}</h1>
            <p class="text-sm text-gray-500">{{ $reseller->reseller_id }} · {{ $reseller->phone }} · {{ $reseller->commission_percentage }}% commission</p>
        </div>
    </div>
    <a href="{{ route('admin.resellers.edit', $reseller) }}" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-sky-600 text-white hover:bg-sky-700"><i data-lucide="pencil" class="w-4 h-4"></i>Edit</a>
</div>

<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    @include('admin.partials._stat-card', ['label' => 'Customers', 'value' => $reseller->customers_count, 'icon' => 'users', 'color' => 'blue'])
    @include('admin.partials._stat-card', ['label' => 'Current Balance', 'value' => '৳' . number_format($reseller->balance, 0), 'icon' => 'wallet', 'color' => 'green'])
    @include('admin.partials._stat-card', ['label' => 'Commission Rate', 'value' => $reseller->commission_percentage . '%', 'icon' => 'percent', 'color' => 'amber'])
    @include('admin.partials._stat-card', ['label' => 'Zone', 'value' => $reseller->zone->name ?? 'None', 'icon' => 'map-pin', 'color' => 'slate'])
</div>

<div class="grid lg:grid-cols-2 gap-6">
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-gray-700"><h2 class="font-semibold text-gray-900 dark:text-white">Reseller Customers</h2></div>
        @if($customers->isEmpty())
            @include('admin.partials._empty', ['message' => 'No customers assigned to this reseller'])
        @else
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-2.5 font-medium">Customer</th>
                    <th class="text-left px-4 py-2.5 font-medium">Package</th>
                    <th class="text-left px-4 py-2.5 font-medium">Status</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($customers as $c)
                        <tr>
                            <td class="px-4 py-2.5"><a href="{{ route('admin.customers.show', $c) }}" class="font-medium text-sky-600 hover:underline">{{ $c->full_name }}</a></td>
                            <td class="px-4 py-2.5 text-xs">{{ $c->package->name ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-xs capitalize">{{ $c->status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="p-4 border-t border-gray-200 dark:border-gray-700">{{ $customers->links() }}</div>
        @endif
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-gray-700"><h2 class="font-semibold text-gray-900 dark:text-white">Recent Payments</h2></div>
        @if($recentPayments->isEmpty())
            @include('admin.partials._empty', ['message' => 'No payments yet'])
        @else
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-2.5 font-medium">Date</th>
                    <th class="text-left px-4 py-2.5 font-medium">Customer</th>
                    <th class="text-right px-4 py-2.5 font-medium">Amount</th>
                    <th class="text-right px-4 py-2.5 font-medium">Commission</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($recentPayments as $p)
                        <tr>
                            <td class="px-4 py-2.5 text-xs">{{ $p->payment_date?->format('d M') }}</td>
                            <td class="px-4 py-2.5 text-xs">{{ $p->customer->full_name ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-right font-medium">৳{{ number_format($p->amount, 0) }}</td>
                            <td class="px-4 py-2.5 text-right text-emerald-600">৳{{ number_format($p->reseller_commission, 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
