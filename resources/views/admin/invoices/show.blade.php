@extends('layouts.app')
@section('title', $invoice->invoice_number)

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $invoice->invoice_number }}</h1>
        <p class="mt-1 text-sm text-gray-500">
            <a href="{{ route('admin.customers.show', $invoice->customer) }}" class="text-sky-600 hover:underline">{{ $invoice->customer->full_name ?? '—' }}</a>
            · {{ $invoice->billing_period_start?->format('d M Y') }} – {{ $invoice->billing_period_end?->format('d M Y') }}
        </p>
    </div>
    <div class="flex flex-wrap gap-2">
        <button type="button" onclick="openModal('payModal')" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-emerald-600 text-white hover:bg-emerald-700"><i data-lucide="banknote" class="w-4 h-4"></i>Record Payment</button>
        <a href="{{ route('admin.invoices.print', $invoice) }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700"><i data-lucide="printer" class="w-4 h-4"></i>Print</a>
        <a href="{{ route('admin.invoices.thermal', $invoice) }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700"><i data-lucide="receipt" class="w-4 h-4"></i>Thermal</a>
        <a href="{{ route('admin.invoices.pdf', $invoice) }}" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700"><i data-lucide="file-down" class="w-4 h-4"></i>PDF</a>
        @if($invoice->status !== 'cancelled' && $invoice->paid_amount == 0)
            <form method="POST" action="{{ route('admin.invoices.cancel', $invoice) }}" onsubmit="return confirm('Cancel this invoice?')">@csrf
                <button class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border border-rose-300 text-rose-700 dark:border-rose-700 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10"><i data-lucide="x-circle" class="w-4 h-4"></i>Cancel</button>
            </form>
        @endif
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        {{-- Invoice items --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                <h2 class="font-semibold text-gray-900 dark:text-white">Invoice Details</h2>
                <span class="px-2.5 py-1 rounded-full text-xs font-medium {{ $invoice->status === 'paid' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : ($invoice->status === 'cancelled' ? 'bg-gray-100 text-gray-400' : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400') }}">{{ ucfirst(str_replace('_', ' ', $invoice->status)) }}</span>
            </div>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                    <tr><td class="px-4 py-2.5 text-gray-500">Package ({{ $invoice->package->name ?? '—' }})</td><td class="px-4 py-2.5 text-right font-medium">৳{{ number_format($invoice->monthly_price, 2) }}</td></tr>
                    <tr><td class="px-4 py-2.5 text-gray-500">Discount</td><td class="px-4 py-2.5 text-right text-emerald-600">− ৳{{ number_format($invoice->discount_amount, 2) }}</td></tr>
                    <tr><td class="px-4 py-2.5 text-gray-500">VAT</td><td class="px-4 py-2.5 text-right">৳{{ number_format($invoice->vat_amount, 2) }}</td></tr>
                    <tr><td class="px-4 py-2.5 text-gray-500">Installation Charge</td><td class="px-4 py-2.5 text-right">৳{{ number_format($invoice->installation_charge, 2) }}</td></tr>
                    <tr><td class="px-4 py-2.5 text-gray-500">Previous Due</td><td class="px-4 py-2.5 text-right">৳{{ number_format($invoice->previous_due, 2) }}</td></tr>
                    <tr class="bg-gray-50 dark:bg-gray-700/40"><td class="px-4 py-3 font-bold text-gray-900 dark:text-white">Total</td><td class="px-4 py-3 text-right font-bold text-lg">৳{{ number_format($invoice->total_amount, 2) }}</td></tr>
                    <tr><td class="px-4 py-2.5 text-emerald-600">Paid</td><td class="px-4 py-2.5 text-right text-emerald-600 font-medium">৳{{ number_format($invoice->paid_amount, 2) }}</td></tr>
                    <tr><td class="px-4 py-2.5 {{ $invoice->due_amount > 0 ? 'text-rose-600 font-semibold' : 'text-gray-400' }}">Due</td><td class="px-4 py-2.5 text-right {{ $invoice->due_amount > 0 ? 'text-rose-600 font-semibold' : 'text-gray-400' }}">৳{{ number_format($invoice->due_amount, 2) }}</td></tr>
                </tbody>
            </table>
        </div>

        {{-- Payments history --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="p-4 border-b border-gray-200 dark:border-gray-700"><h2 class="font-semibold text-gray-900 dark:text-white">Payment History</h2></div>
            @if($invoice->payments->isEmpty())
                @include('admin.partials._empty', ['message' => 'No payments recorded yet'])
            @else
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                        <th class="text-left px-4 py-2.5 font-medium">Payment #</th><th class="text-left px-4 py-2.5 font-medium">Date</th>
                        <th class="text-left px-4 py-2.5 font-medium">Method</th><th class="text-left px-4 py-2.5 font-medium">Amount</th><th class="text-left px-4 py-2.5 font-medium">Status</th><th class="text-right px-4 py-2.5 font-medium"></th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach($invoice->payments as $payment)
                            <tr>
                                <td class="px-4 py-2.5">{{ $payment->payment_number }}</td>
                                <td class="px-4 py-2.5 text-xs">{{ $payment->payment_date?->format('d M Y') }}</td>
                                <td class="px-4 py-2.5 text-xs uppercase">{{ $payment->payment_method }}</td>
                                <td class="px-4 py-2.5 font-medium">৳{{ number_format($payment->amount, 2) }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="px-2 py-0.5 rounded text-xs {{ $payment->status === 'completed' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : ($payment->status === 'reversed' ? 'bg-gray-100 text-gray-400 line-through' : 'bg-amber-50 text-amber-700') }}">{{ $payment->status }}</span>
                                </td>
                                <td class="px-4 py-2.5 text-right">
                                    @if($payment->status === 'completed')
                                        <button type="button" onclick="openModal('reverse{{ $payment->id }}')" class="p-1.5 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10 rounded" title="Reverse"><i data-lucide="undo-2" class="w-4 h-4"></i></button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold text-gray-900 dark:text-white mb-3">Summary</h2>
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Due Date</dt><dd>{{ $invoice->due_date?->format('d M Y') }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Billing Type</dt><dd class="capitalize">{{ $invoice->billing_type }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Created</dt><dd class="text-xs">{{ $invoice->created_at->format('d M Y h:i A') }}</dd></div>
                @if($invoice->notes)<div class="pt-2 border-t border-gray-100 dark:border-gray-700 text-xs text-gray-500">{{ $invoice->notes }}</div>@endif
            </dl>
        </div>
        @if($transactions->isNotEmpty())
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h2 class="font-semibold text-gray-900 dark:text-white mb-3">Transactions</h2>
                <ul class="space-y-2 text-sm">
                    @foreach($transactions as $tx)
                        <li class="flex items-center justify-between gap-2">
                            <span class="text-xs text-gray-500 truncate">{{ $tx->transaction_number }}</span>
                            <span class="font-medium {{ $tx->type === 'credit' ? 'text-emerald-600' : 'text-rose-600' }}">৳{{ number_format($tx->amount, 2) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</div>

{{-- Pay modal --}}
<div id="payModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/50" onclick="closeModal('payModal')"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 max-w-md w-full p-6">
        <h3 class="font-semibold text-gray-900 dark:text-white mb-4">Record Payment</h3>
        <form method="POST" action="{{ route('admin.invoices.pay', $invoice) }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Amount (BDT)</label>
                <input type="number" name="amount" value="{{ $invoice->due_amount }}" min="0.01" step="0.01" required max="{{ $invoice->due_amount }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                <p class="mt-1 text-xs text-gray-500">Invoice due: ৳{{ number_format($invoice->due_amount, 2) }}</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Method</label>
                <select name="payment_method" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    @foreach(['cash', 'bkash', 'nagad', 'rocket', 'bank', 'online'] as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Reference</label>
                <input type="text" name="transaction_reference" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="flex gap-2 pt-2">
                <button type="submit" class="flex-1 px-4 py-2.5 bg-emerald-600 text-white text-sm font-medium rounded-lg hover:bg-emerald-700">Save Payment</button>
                <button type="button" onclick="closeModal('payModal')" class="px-4 py-2.5 text-sm text-gray-500 hover:text-gray-700">Cancel</button>
            </div>
        </form>
    </div>
</div>

{{-- Reverse modals --}}
@foreach($invoice->payments->where('status', 'completed') as $payment)
    <div id="reverse{{ $payment->id }}" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/50" onclick="closeModal('reverse{{ $payment->id }}')"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 max-w-md w-full p-6">
            <h3 class="font-semibold text-gray-900 dark:text-white mb-1">Reverse Payment</h3>
            <p class="text-xs text-gray-500 mb-4">{{ $payment->payment_number }} · ৳{{ number_format($payment->amount, 2) }} — records are preserved, a reversal entry is added.</p>
            <form method="POST" action="{{ route('admin.payments.reverse', $payment) }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Reason <span class="text-rose-500">*</span></label>
                    <input type="text" name="reason" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="submit" class="flex-1 px-4 py-2.5 bg-rose-600 text-white text-sm font-medium rounded-lg hover:bg-rose-700">Reverse Payment</button>
                    <button type="button" onclick="closeModal('reverse{{ $payment->id }}')" class="px-4 py-2.5 text-sm text-gray-500 hover:text-gray-700">Cancel</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
<script>
function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
function closeModal(id) { document.getElementById(id).classList.add('hidden'); }
document.addEventListener('keydown', e => { if (e.key === 'Escape') document.querySelectorAll('.fixed.inset-0.z-50').forEach(m => m.classList.add('hidden')); });
</script>
@endpush
