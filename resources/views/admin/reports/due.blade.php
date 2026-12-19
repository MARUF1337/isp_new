@extends('layouts.app')
@section('title', 'Due Report')

@section('content')
@include('admin.partials._page-header', ['title' => 'Due Report', 'subtitle' => 'Outstanding receivables'])

<div class="grid grid-cols-2 gap-4 mb-6">
    @include('admin.partials._stat-card', ['label' => 'Customer Dues', 'value' => '৳' . number_format($totalDue, 0), 'icon' => 'users', 'color' => 'red'])
    @include('admin.partials._stat-card', ['label' => 'Invoice Dues', 'value' => '৳' . number_format($invoiceDue, 0), 'icon' => 'file-text', 'color' => 'amber'])
</div>

<div class="grid lg:grid-cols-2 gap-6">
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-gray-700"><h2 class="font-semibold text-gray-900 dark:text-white">Customers with Due</h2></div>
        @if($customers->isEmpty())
            @include('admin.partials._empty', ['message' => 'No customer dues'])
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                        <th class="text-left px-4 py-2.5 font-medium">Customer</th>
                        <th class="text-left px-4 py-2.5 font-medium">Package</th>
                        <th class="text-left px-4 py-2.5 font-medium">Status</th>
                        <th class="text-right px-4 py-2.5 font-medium">Due</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($customers as $customer)
                            <tr>
                                <td class="px-4 py-2.5">
                                    <a href="{{ route('admin.customers.show', $customer) }}" class="font-medium text-gray-900 dark:text-white hover:text-sky-600">{{ $customer->full_name }}</a>
                                    <p class="text-xs text-gray-500">{{ $customer->customer_id }}</p>
                                </td>
                                <td class="px-4 py-2.5 text-xs">{{ $customer->package->name ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-xs capitalize">{{ str_replace('_', ' ', $customer->status) }}</td>
                                <td class="px-4 py-2.5 text-right font-semibold text-rose-600">৳{{ number_format($customer->previous_due, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-gray-200 dark:border-gray-700">{{ $customers->links() }}</div>
        @endif
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-gray-700"><h2 class="font-semibold text-gray-900 dark:text-white">Unpaid Invoices (top 50)</h2></div>
        @if($invoices->isEmpty())
            @include('admin.partials._empty', ['message' => 'No unpaid invoices'])
        @else
            <div class="overflow-x-auto max-h-[32rem]">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                        <th class="text-left px-4 py-2.5 font-medium">Invoice</th>
                        <th class="text-left px-4 py-2.5 font-medium">Customer</th>
                        <th class="text-left px-4 py-2.5 font-medium">Due Date</th>
                        <th class="text-right px-4 py-2.5 font-medium">Due</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($invoices as $invoice)
                            <tr>
                                <td class="px-4 py-2.5"><a href="{{ route('admin.invoices.show', $invoice) }}" class="text-sky-600 hover:underline">{{ $invoice->invoice_number }}</a></td>
                                <td class="px-4 py-2.5">{{ $invoice->customer->full_name ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-xs {{ $invoice->due_date?->isPast() ? 'text-rose-500' : '' }}">{{ $invoice->due_date?->format('d M Y') }}</td>
                                <td class="px-4 py-2.5 text-right font-medium text-rose-600">৳{{ number_format($invoice->due_amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
