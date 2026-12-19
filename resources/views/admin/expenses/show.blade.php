@extends('layouts.app')
@section('title', $expense->expense_number)

@section('content')
@include('admin.partials._page-header', ['title' => 'Expense: ' . $expense->expense_number])

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 mb-6">
    <div class="grid md:grid-cols-4 gap-4">
        <div>
            <dt class="text-xs font-medium text-gray-500">Expense #</dt>
            <dd class="font-medium text-gray-900 dark:text-white">{{ $expense->expense_number }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium text-gray-500">Date</dt>
            <dd>{{ $expense->expense_date?->format('d M Y') }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium text-gray-500">Category</dt>
            <dd><span class="px-2 py-0.5 rounded text-xs font-medium bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">{{ ucfirst(str_replace('_', ' ', $expense->category)) }}</span></dd>
        </div>
        <div>
            <dt class="text-xs font-medium text-gray-500">Amount</dt>
            <dd class="font-semibold text-rose-600">৳{{ number_format($expense->amount, 2) }}</dd>
        </div>
    </div>

    <dl class="mt-4 space-y-2.5 text-sm">
        <div class="flex justify-between"><dt class="text-gray-500">Vendor</dt><dd class="font-medium">{{ $expense->vendor_name ?? '—' }}</dd></div>
        <div class="flex justify-between"><dt class="text-gray-500">Receipt #</dt><dd>{{ $expense->receipt_number ?? '—' }}</dd></div>
        <div class="flex justify-between"><dt class="text-gray-500">Created By</dt><dd>{{ $expense->creator->name ?? '—' }}</dd></div>
        <div class="flex justify-between"><dt class="text-gray-500">Approved By</dt><dd>{{ $expense->approver->name ?? '<span class="text-amber-600">Pending</span>' }}</dd></div>
        <div class="flex justify-between"><dt class="text-gray-500">Description</dt><dd class="text-xs text-gray-500">{{ $expense->description }}</dd></div>
    </dl>
</div>

<div class="flex items-center gap-3">
    @if(!$expense->approved_by)
        <form method="POST" action="{{ route('admin.expenses.approve', $expense) }}">@csrf
            <button class="px-4 py-2 text-sm font-medium rounded-lg bg-emerald-600 text-white hover:bg-emerald-700">Approve</button>
        </form>
    @endif
    <a href="{{ route('admin.expenses.edit', $expense) }}" class="px-4 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700">Edit</a>
    <a href="{{ route('admin.expenses.index') }}" class="text-sm text-gray-500 hover:text-gray-700">Back</a>
</div>
@endsection
