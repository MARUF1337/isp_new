@extends('layouts.app')
@section('title', 'Edit Expense')

@section('content')
@include('admin.partials._page-header', ['title' => 'Edit: ' . $expense->expense_number])

<form method="POST" action="{{ route('admin.expenses.update', $expense) }}" class="max-w-2xl">
    @csrf
    @method('PUT')
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-4">
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Category <span class="text-rose-500">*</span></label>
                <select name="category" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    @foreach($categories as $c)<option value="{{ $c }}" @selected(old('category', $expense->category) === $c)>{{ ucfirst(str_replace('_', ' ', $c)) }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Amount (BDT) <span class="text-rose-500">*</span></label>
                <input type="number" name="amount" value="{{ old('amount', $expense->amount) }}" min="0.01" step="0.01" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Expense Date <span class="text-rose-500">*</span></label>
            <input type="date" name="expense_date" value="{{ old('expense_date', $expense->expense_date?->toDateString()) }}" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Vendor Name</label>
            <input type="text" name="vendor_name" value="{{ old('vendor_name', $expense->vendor_name) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Receipt Number</label>
            <input type="text" name="receipt_number" value="{{ old('receipt_number', $expense->receipt_number) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Description</label>
            <textarea name="description" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">{{ old('description', $expense->description) }}</textarea>
        </div>
        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="px-5 py-2.5 bg-sky-600 text-white text-sm font-medium rounded-lg hover:bg-sky-700">Update Expense</button>
            <a href="{{ route('admin.expenses.index') }}" class="text-sm text-gray-500 hover:text-gray-700">Cancel</a>
        </div>
    </div>
</form>
@endsection
