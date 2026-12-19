@extends('layouts.app')
@section('title', 'New Invoice')

@section('content')
@include('admin.partials._page-header', ['title' => 'Generate Invoice', 'subtitle' => 'Creates an invoice from the customer\'s current package pricing'])

<form method="POST" action="{{ route('admin.invoices.store') }}" class="max-w-2xl">
    @csrf
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Customer <span class="text-rose-500">*</span></label>
            <select name="customer_id" id="customerSel" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                <option value="">— Select customer —</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}" data-price="{{ $customer->monthly_bill }}" data-due="{{ $customer->previous_due }}">
                        {{ $customer->customer_id }} — {{ $customer->full_name }} (৳{{ number_format($customer->monthly_bill, 0) }}/mo @if($customer->previous_due > 0) · due ৳{{ number_format($customer->previous_due, 0) }} @endif)
                    </option>
                @endforeach
            </select>
        </div>
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Billing Period Start</label>
                <input type="date" name="billing_period_start" value="{{ now()->startOfMonth()->toDateString() }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Billing Period End</label>
                <input type="date" name="billing_period_end" value="{{ now()->endOfMonth()->toDateString() }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Notes</label>
            <textarea name="notes" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm"></textarea>
        </div>
        <div id="preview" class="hidden text-sm bg-sky-50 dark:bg-sky-500/10 border border-sky-200 dark:border-sky-800 rounded-lg p-3 text-sky-800 dark:text-sky-300"></div>
        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-sky-600 text-white text-sm font-medium rounded-lg hover:bg-sky-700"><i data-lucide="file-plus-2" class="w-4 h-4"></i>Generate Invoice</button>
            <a href="{{ route('admin.invoices.index') }}" class="text-sm text-gray-500 hover:text-gray-700">Cancel</a>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.getElementById('customerSel').addEventListener('change', e => {
    const opt = e.target.selectedOptions[0];
    const box = document.getElementById('preview');
    if (!opt.value) { box.classList.add('hidden'); return; }
    box.classList.remove('hidden');
    box.textContent = `Preview: package ৳${Number(opt.dataset.price).toFixed(2)}` + (Number(opt.dataset.due) > 0 ? ` + previous due ৳${Number(opt.dataset.due).toFixed(2)}` : '');
});
</script>
@endpush
