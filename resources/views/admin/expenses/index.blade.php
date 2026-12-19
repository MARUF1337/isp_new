@extends('layouts.app')
@section('title', 'Expenses')

@section('content')
@include('admin.partials._page-header', ['title' => 'Expenses', 'subtitle' => 'Track operational costs', 'createRoute' => 'admin.expenses.create', 'createLabel' => 'New Expense'])

<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    @include('admin.partials._stat-card', ['label' => 'Today', 'value' => '৳' . number_format($stats['today'], 0), 'icon' => 'calendar', 'color' => 'blue'])
    @include('admin.partials._stat-card', ['label' => 'This Month', 'value' => '৳' . number_format($stats['month'], 0), 'icon' => 'calendar-days', 'color' => 'green'])
    @include('admin.partials._stat-card', ['label' => 'This Year', 'value' => '৳' . number_format($stats['year'], 0), 'icon' => 'calendar-range', 'color' => 'violet'])
    @include('admin.partials._stat-card', ['label' => 'Count This Month', 'value' => $stats['count_month'], 'icon' => 'receipt', 'color' => 'amber'])
</div>

<form method="GET" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3 mb-4 flex flex-wrap items-end gap-2">
    <div class="relative flex-1 min-w-48">
        <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Expense #, vendor, description…" class="w-full pl-9 pr-3 py-2 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
    </div>
    <select name="category" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm py-2">
        <option value="">All Categories</option>
        @foreach(['salary', 'office_rent', 'electricity', 'internet_bandwidth', 'equipment', 'transport', 'marketing', 'maintenance', 'other'] as $c)
            <option value="{{ $c }}" @selected(request('category') === $c)>{{ ucfirst(str_replace('_', ' ', $c)) }}</option>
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
    @if($expenses->isEmpty())
        @include('admin.partials._empty', ['message' => 'No expenses recorded', 'icon' => 'receipt', 'action' => route('admin.expenses.create'), 'actionLabel' => 'Record Expense'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-3 font-medium">Date</th>
                    <th class="text-left px-4 py-3 font-medium">Category</th>
                    <th class="text-left px-4 py-3 font-medium">Vendor</th>
                    <th class="text-left px-4 py-3 font-medium">Description</th>
                    <th class="text-right px-4 py-3 font-medium">Amount</th>
                    <th class="text-left px-4 py-3 font-medium">Status</th>
                    <th class="text-right px-4 py-3 font-medium">Actions</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($expenses as $expense)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-3 text-xs whitespace-nowrap">{{ $expense->expense_date?->format('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded text-xs font-medium bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">{{ ucfirst(str_replace('_', ' ', $expense->category)) }}</span>
                            </td>
                            <td class="px-4 py-3 text-sm">{{ $expense->vendor_name ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500 max-w-48 truncate">{{ $expense->description }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-rose-600">৳{{ number_format($expense->amount, 2) }}</td>
                            <td class="px-4 py-3">
                                @if($expense->approved_by)
                                    <span class="px-2 py-0.5 rounded text-xs font-medium bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">Approved</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-xs font-medium bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">Pending</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.expenses.show', $expense) }}" class="p-2 rounded-md text-gray-400 hover:text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-500/10"><i data-lucide="eye" class="w-4 h-4"></i></a>
                                    <a href="{{ route('admin.expenses.edit', $expense) }}" class="p-2 rounded-md text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700"><i data-lucide="pencil" class="w-4 h-4"></i></a>
                                    @if(!$expense->approved_by)
                                        <form method="POST" action="{{ route('admin.expenses.approve', $expense) }}">@csrf
                                            <button class="p-2 rounded-md text-gray-400 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-500/10" title="Approve"><i data-lucide="check-circle" class="w-4 h-4"></i></button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.expenses.destroy', $expense) }}" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')
                                        <button class="p-2 rounded-md text-gray-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/10"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">{{ $expenses->links() }}</div>
    @endif
</div>
@endsection
