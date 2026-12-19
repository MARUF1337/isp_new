@extends('layouts.app')
@section('title', 'Payments')

@section('content')
@include('admin.partials._page-header', ['title' => 'Payments', 'subtitle' => 'All collections across cash, mobile & online channels'])

<div class="grid grid-cols-3 gap-4 mb-6">
    @include('admin.partials._stat-card', ['label' => 'Today Collection', 'value' => '৳' . number_format($stats['today_total'], 0), 'icon' => 'banknote', 'color' => 'green', 'sub' => $stats['count_today'] . ' payments'])
    @include('admin.partials._stat-card', ['label' => 'This Month', 'value' => '৳' . number_format($stats['month_total'], 0), 'icon' => 'calendar', 'color' => 'blue'])
    @include('admin.partials._stat-card', ['label' => 'Showing', 'value' => $payments->total() . ' records', 'icon' => 'list', 'color' => 'slate'])
</div>

<form method="GET" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3 mb-4 flex flex-wrap gap-2">
    <div class="relative flex-1 min-w-48">
        <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Payment #, customer, reference…" class="w-full pl-9 pr-3 py-2 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
    </div>
    <select name="payment_method" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm py-2">
        <option value="">All Methods</option>
        @foreach(['cash', 'bkash', 'nagad', 'rocket', 'bank', 'online'] as $m)
            <option value="{{ $m }}" @selected(request('payment_method') === $m)>{{ ucfirst($m) }}</option>
        @endforeach
    </select>
    <label class="inline-flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300 px-2">
        <input type="checkbox" name="today" value="1" @checked(request('today')) class="rounded border-gray-300 text-sky-600"> Today only
    </label>
    <button class="px-4 py-2 rounded-lg bg-gray-800 dark:bg-gray-700 text-white text-sm font-medium hover:bg-gray-700">Filter</button>
</form>

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    @if($payments->isEmpty())
        @include('admin.partials._empty', ['message' => 'No payments found'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-3 font-medium">Payment #</th>
                    <th class="text-left px-4 py-3 font-medium">Customer</th>
                    <th class="text-left px-4 py-3 font-medium">Invoice</th>
                    <th class="text-left px-4 py-3 font-medium">Type</th>
                    <th class="text-left px-4 py-3 font-medium">Method</th>
                    <th class="text-left px-4 py-3 font-medium">Amount</th>
                    <th class="text-left px-4 py-3 font-medium">Commission</th>
                    <th class="text-left px-4 py-3 font-medium">Date</th>
                    <th class="text-left px-4 py-3 font-medium">Status</th>
                    <th class="text-right px-4 py-3 font-medium"></th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($payments as $payment)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-3 text-xs">{{ $payment->payment_number }}</td>
                            <td class="px-4 py-3">
                                @if($payment->customer)
                                    <a href="{{ route('admin.customers.show', $payment->customer) }}" class="text-gray-900 dark:text-white hover:text-sky-600">{{ $payment->customer->full_name }}</a>
                                @else <span class="text-gray-400">—</span> @endif
                            </td>
                            <td class="px-4 py-3 text-xs">
                                @if($payment->invoice)<a href="{{ route('admin.invoices.show', $payment->invoice) }}" class="text-sky-600 hover:underline">{{ $payment->invoice->invoice_number }}</a>@else — @endif
                            </td>
                            <td class="px-4 py-3 text-xs capitalize">{{ str_replace('_', ' ', $payment->payment_type) }}</td>
                            <td class="px-4 py-3 text-xs uppercase">{{ $payment->payment_method }}</td>
                            <td class="px-4 py-3 font-semibold">৳{{ number_format($payment->amount, 2) }}</td>
                            <td class="px-4 py-3 text-xs text-violet-600">{{ $payment->reseller_commission > 0 ? '৳' . number_format($payment->reseller_commission, 2) : '—' }}</td>
                            <td class="px-4 py-3 text-xs whitespace-nowrap">{{ $payment->payment_date?->format('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $payment->status === 'completed' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : ($payment->status === 'reversed' ? 'bg-gray-100 text-gray-400 line-through' : 'bg-amber-50 text-amber-700') }}">{{ $payment->status }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if($payment->status === 'completed')
                                    <button type="button" onclick="openModal('rev{{ $payment->id }}')" class="p-2 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10 rounded" title="Reverse"><i data-lucide="undo-2" class="w-4 h-4"></i></button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">{{ $payments->links() }}</div>
    @endif
</div>

@foreach($payments->where('status', 'completed') as $payment)
    <div id="rev{{ $payment->id }}" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/50" onclick="closeModal('rev{{ $payment->id }}')"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 max-w-md w-full p-6">
            <h3 class="font-semibold text-gray-900 dark:text-white mb-1">Reverse Payment</h3>
            <p class="text-xs text-gray-500 mb-4">{{ $payment->payment_number }} · ৳{{ number_format($payment->amount, 2) }}</p>
            <form method="POST" action="{{ route('admin.payments.reverse', $payment) }}" class="space-y-3">
                @csrf
                <input type="text" name="reason" required placeholder="Reason (required)" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                <div class="flex gap-2 pt-1">
                    <button type="submit" class="flex-1 px-4 py-2.5 bg-rose-600 text-white text-sm font-medium rounded-lg hover:bg-rose-700">Reverse</button>
                    <button type="button" onclick="closeModal('rev{{ $payment->id }}')" class="px-4 py-2.5 text-sm text-gray-500">Cancel</button>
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
</script>
@endpush
