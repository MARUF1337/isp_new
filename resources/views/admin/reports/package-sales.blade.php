@extends('layouts.app')
@section('title', 'Package Sales')

@section('content')
@include('admin.partials._page-header', ['title' => 'Package & Reseller Sales'])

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

<div class="grid lg:grid-cols-2 gap-6">
    {{-- Package-wise sales --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-gray-700"><h2 class="font-semibold text-gray-900 dark:text-white">Package-wise Sales</h2></div>
        @if($sales->isEmpty())
            @include('admin.partials._empty', ['message' => 'No sales in this range'])
        @else
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-2.5 font-medium">Package</th>
                    <th class="text-right px-4 py-2.5 font-medium">Payments</th>
                    <th class="text-right px-4 py-2.5 font-medium">Total</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($sales as $sale)
                        <tr>
                            <td class="px-4 py-2.5 font-medium">{{ $sale->name }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $sale->count }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold text-emerald-600">৳{{ number_format($sale->total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    {{-- Reseller sales --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-gray-700"><h2 class="font-semibold text-gray-900 dark:text-white">Reseller Sales & Commission</h2></div>
        @if($resellers->isEmpty())
            @include('admin.partials._empty', ['message' => 'No resellers yet'])
        @else
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-2.5 font-medium">Reseller</th>
                    <th class="text-left px-4 py-2.5 font-medium">Zone</th>
                    <th class="text-right px-4 py-2.5 font-medium">Customers</th>
                    <th class="text-right px-4 py-2.5 font-medium">Sales</th>
                    <th class="text-right px-4 py-2.5 font-medium">Commission</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($resellers as $reseller)
                        <tr>
                            <td class="px-4 py-2.5">
                                <a href="{{ route('admin.resellers.show', $reseller) }}" class="font-medium text-gray-900 dark:text-white hover:text-sky-600">{{ $reseller->name }}</a>
                            </td>
                            <td class="px-4 py-2.5 text-xs">{{ $reseller->zone->name ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-right">{{ $reseller->customers_count }}</td>
                            <td class="px-4 py-2.5 text-right font-medium">৳{{ number_format($reseller->sales_total, 0) }}</td>
                            <td class="px-4 py-2.5 text-right text-violet-600">৳{{ number_format($reseller->commission_total, 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>

{{-- Top packages by customer count --}}
<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 mt-6">
    <h2 class="font-semibold text-gray-900 dark:text-white mb-4">Package Distribution (active customers)</h2>
    <canvas id="pkgChart" height="90"></canvas>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
new Chart(document.getElementById('pkgChart'), {
    type: 'bar',
    data: {
        labels: {!! json_encode($packages->pluck('name')) !!},
        datasets: [{ label: 'Customers', data: {!! json_encode($packages->pluck('customers_count')) !!}, backgroundColor: '#8b5cf6', borderRadius: 6 }]
    },
    options: { indexAxis: 'y', plugins: { legend: { display: false } } }
});
</script>
@endpush
