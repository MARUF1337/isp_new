@extends('layouts.app')
@section('title', 'Collection Report')

@section('content')
@include('admin.partials._page-header', ['title' => 'Collection Report'])

<form method="GET" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3 mb-6 flex flex-wrap items-end gap-3">
    <div>
        <label class="block text-xs font-medium text-gray-500 mb-1">From</label>
        <input type="date" name="from" value="{{ $from }}" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm py-2">
    </div>
    <div>
        <label class="block text-xs font-medium text-gray-500 mb-1">To</label>
        <input type="date" name="to" value="{{ $to }}" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm py-2">
    </div>
    <button class="px-4 py-2 rounded-lg bg-sky-600 text-white text-sm font-medium hover:bg-sky-700">Apply</button>
</form>

<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        {{-- Daily chart --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold text-gray-900 dark:text-white mb-4">Daily Collection</h2>
            <canvas id="dailyChart" height="90"></canvas>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="p-4 border-b border-gray-200 dark:border-gray-700"><h2 class="font-semibold text-gray-900 dark:text-white">Payments ({{ $payments->total() }})</h2></div>
            @if($payments->isEmpty())
                @include('admin.partials._empty', ['message' => 'No payments in this range'])
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                            <th class="text-left px-4 py-2.5 font-medium">Date</th><th class="text-left px-4 py-2.5 font-medium">Payment</th>
                            <th class="text-left px-4 py-2.5 font-medium">Customer</th><th class="text-left px-4 py-2.5 font-medium">Method</th>
                            <th class="text-left px-4 py-2.5 font-medium">Collector</th><th class="text-right px-4 py-2.5 font-medium">Amount</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($payments as $payment)
                                <tr>
                                    <td class="px-4 py-2.5 text-xs whitespace-nowrap">{{ $payment->payment_date?->format('d M Y') }}</td>
                                    <td class="px-4 py-2.5 text-xs">{{ $payment->payment_number }}</td>
                                    <td class="px-4 py-2.5">{{ $payment->customer->full_name ?? '—' }}</td>
                                    <td class="px-4 py-2.5 text-xs uppercase">{{ $payment->payment_method }}</td>
                                    <td class="px-4 py-2.5 text-xs">{{ $payment->collector->name ?? '—' }}</td>
                                    <td class="px-4 py-2.5 text-right font-medium">৳{{ number_format($payment->amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t border-gray-200 dark:border-gray-700">{{ $payments->links() }}</div>
            @endif
        </div>
    </div>

    <div class="space-y-6">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold text-gray-900 dark:text-white mb-3">By Payment Method</h2>
            <div class="space-y-3">
                @forelse($byMethod as $method => $total)
                    <div class="flex items-center justify-between text-sm">
                        <span class="uppercase text-xs font-medium text-gray-600 dark:text-gray-300">{{ $method }}</span>
                        <span class="font-semibold">৳{{ number_format($total, 2) }}</span>
                    </div>
                    <div class="h-1.5 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                        @php $pct = $byMethod->sum() > 0 ? round($total / $byMethod->sum() * 100) : 0; @endphp
                        <div class="h-full rounded-full bg-sky-500" style="width: {{ $pct }}%"></div>
                    </div>
                @empty
                    <p class="text-sm text-gray-400">No data</p>
                @endforelse
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold text-gray-900 dark:text-white mb-3">Range Total</h2>
            <p class="text-3xl font-bold text-emerald-600">৳{{ number_format($daily->sum('total'), 2) }}</p>
            <p class="mt-1 text-xs text-gray-500">{{ $daily->sum('count') }} payments across {{ $daily->count() }} days</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
new Chart(document.getElementById('dailyChart'), {
    type: 'bar',
    data: {
        labels: {!! json_encode($daily->pluck('day')->map(fn ($d) => \Carbon\Carbon::parse($d)->format('d M'))) !!},
        datasets: [{ label: 'Collection (BDT)', data: {!! json_encode($daily->pluck('total')) !!}, backgroundColor: '#0ea5e9', borderRadius: 6 }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
</script>
@endpush
