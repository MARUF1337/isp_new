@extends('layouts.app')
@section('title', 'Invoices')

@section('content')
@include('admin.partials._page-header', ['title' => 'Invoices', 'subtitle' => 'Billing documents and collection status', 'createRoute' => 'admin.invoices.create', 'createLabel' => 'New Invoice'])

<div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
    @include('admin.partials._stat-card', ['label' => 'Total', 'value' => $stats['total'], 'icon' => 'file-text', 'color' => 'blue'])
    @include('admin.partials._stat-card', ['label' => 'Unpaid', 'value' => $stats['unpaid'], 'icon' => 'clock', 'color' => 'amber'])
    @include('admin.partials._stat-card', ['label' => 'Partially Paid', 'value' => $stats['partial'], 'icon' => 'loader', 'color' => 'cyan'])
    @include('admin.partials._stat-card', ['label' => 'Paid', 'value' => $stats['paid'], 'icon' => 'check-circle', 'color' => 'green'])
    @include('admin.partials._stat-card', ['label' => 'Total Due (BDT)', 'value' => number_format($stats['total_due'], 0), 'icon' => 'alert-circle', 'color' => 'red'])
</div>

<form method="GET" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3 mb-4 flex flex-wrap gap-2">
    <div class="relative flex-1 min-w-48">
        <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Invoice #, customer…" class="w-full pl-9 pr-3 py-2 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
    </div>
    <select name="status" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm py-2">
        <option value="">All Status</option>
        @foreach(['unpaid', 'partially_paid', 'paid', 'overdue', 'cancelled'] as $s)
            <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
        @endforeach
    </select>
    <button class="px-4 py-2 rounded-lg bg-gray-800 dark:bg-gray-700 text-white text-sm font-medium hover:bg-gray-700">Filter</button>
</form>

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    @if($invoices->isEmpty())
        @include('admin.partials._empty', ['message' => 'No invoices found', 'icon' => 'file-text', 'action' => route('admin.invoices.create'), 'actionLabel' => 'Generate Invoice'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-3 font-medium">Invoice #</th>
                    <th class="text-left px-4 py-3 font-medium">Customer</th>
                    <th class="text-left px-4 py-3 font-medium">Period</th>
                    <th class="text-left px-4 py-3 font-medium">Total</th>
                    <th class="text-left px-4 py-3 font-medium">Paid</th>
                    <th class="text-left px-4 py-3 font-medium">Due</th>
                    <th class="text-left px-4 py-3 font-medium">Due Date</th>
                    <th class="text-left px-4 py-3 font-medium">Status</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($invoices as $invoice)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-3"><a href="{{ route('admin.invoices.show', $invoice) }}" class="font-medium text-sky-600 hover:underline">{{ $invoice->invoice_number }}</a></td>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.customers.show', $invoice->customer) }}" class="text-gray-900 dark:text-white hover:text-sky-600">{{ $invoice->customer->full_name ?? '—' }}</a>
                                <p class="text-xs text-gray-500">{{ $invoice->customer->customer_id ?? '' }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ $invoice->billing_period_start?->format('d M') }} – {{ $invoice->billing_period_end?->format('d M Y') }}</td>
                            <td class="px-4 py-3 font-semibold">৳{{ number_format($invoice->total_amount, 2) }}</td>
                            <td class="px-4 py-3 text-emerald-600">৳{{ number_format($invoice->paid_amount, 2) }}</td>
                            <td class="px-4 py-3 {{ $invoice->due_amount > 0 ? 'text-rose-600 font-medium' : 'text-gray-400' }}">{{ $invoice->due_amount > 0 ? '৳' . number_format($invoice->due_amount, 2) : '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $invoice->due_date?->format('d M Y') }}</td>
                            <td class="px-4 py-3">
                                @php
                                    $st = ['paid' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400', 'unpaid' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400', 'partially_paid' => 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-400', 'overdue' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400', 'cancelled' => 'bg-gray-100 text-gray-400'];
                                @endphp
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $st[$invoice->status] ?? '' }}">{{ ucfirst(str_replace('_', ' ', $invoice->status)) }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">{{ $invoices->links() }}</div>
    @endif
</div>
@endsection
