@extends('layouts.app')
@section('title', 'Transactions')

@section('content')
@include('admin.partials._page-header', ['title' => 'Transaction Ledger', 'subtitle' => 'Complete audit trail of all financial movements'])

<div class="grid grid-cols-3 gap-4 mb-6">
    @include('admin.partials._stat-card', ['label' => 'Credits This Month', 'value' => '৳' . number_format($stats['credit_month'], 0), 'icon' => 'arrow-up-circle', 'color' => 'green'])
    @include('admin.partials._stat-card', ['label' => 'Debits This Month', 'value' => '৳' . number_format($stats['debit_month'], 0), 'icon' => 'arrow-down-circle', 'color' => 'red'])
    @include('admin.partials._stat-card', ['label' => 'Total Entries', 'value' => number_format($stats['count']), 'icon' => 'list', 'color' => 'blue'])
</div>

<form method="GET" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3 mb-4 flex flex-wrap items-end gap-2">
    <div class="relative flex-1 min-w-48">
        <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="TXN #, customer, description…" class="w-full pl-9 pr-3 py-2 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
    </div>
    <select name="type" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm py-2">
        <option value="">All Types</option>
        <option value="credit" @selected(request('type') === 'credit')>Credit</option>
        <option value="debit" @selected(request('type') === 'debit')>Debit</option>
    </select>
    <select name="category" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm py-2">
        <option value="">All Categories</option>
        @foreach(['renewal', 'advance', 'adjustment', 'payment_reversal', 'installation', 'other'] as $c)
            <option value="{{ $c }}" @selected(request('category') === $c)>{{ ucfirst($c) }}</option>
        @endforeach
    </select>
    <div>
        <label class="block text-xs font-medium text-gray-500 mb-1">From</label>
        <input type="date" name="from" value="{{ request('from') }}" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm py-2">
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-500 mb-1">To</label>
        <input type="date" name="to" value="{{ request('to') }}" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm py-2">
    </div>
    <button class="px-4 py-2 rounded-lg bg-gray-800 dark:bg-gray-700 text-white text-sm font-medium hover:bg-gray-700">Filter</button>
</form>

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    @if($transactions->isEmpty())
        @include('admin.partials._empty', ['message' => 'No transactions found'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-3 font-medium">TXN #</th>
                    <th class="text-left px-4 py-3 font-medium">Date</th>
                    <th class="text-left px-4 py-3 font-medium">Customer</th>
                    <th class="text-left px-4 py-3 font-medium">Type</th>
                    <th class="text-left px-4 py-3 font-medium">Category</th>
                    <th class="text-right px-4 py-3 font-medium">Amount</th>
                    <th class="text-left px-4 py-3 font-medium">Description</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($transactions as $tx)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-3 text-xs">{{ $tx->transaction_number }}</td>
                            <td class="px-4 py-3 text-xs whitespace-nowrap">{{ $tx->created_at->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3">
                                @if($tx->customer)
                                    <a href="{{ route('admin.customers.show', $tx->customer) }}" class="text-sky-600 hover:underline text-xs">{{ $tx->customer->full_name }}</a>
                                    <p class="text-xs text-gray-400">{{ $tx->customer->customer_id }}</p>
                                @else <span class="text-gray-400">—</span> @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $tx->type === 'credit' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400' }}">{{ $tx->type }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $tx->category }}</td>
                            <td class="px-4 py-3 text-right font-semibold {{ $tx->type === 'credit' ? 'text-emerald-600' : 'text-rose-600' }}">৳{{ number_format($tx->amount, 2) }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500 max-w-64 truncate" title="{{ $tx->description }}">{{ $tx->description }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">{{ $transactions->links() }}</div>
    @endif
</div>
@endsection
