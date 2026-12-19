@extends('layouts.app')
@section('title', 'Revenue Report')

@section('content')
@include('admin.partials._page-header', ['title' => 'Revenue & Profit/Loss', 'subtitle' => 'Monthly revenue vs expenses'])

<form method="GET" class="mb-6">
    <select name="year" onchange="this.form.submit()" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm py-2">
        @for($y = now()->year; $y >= now()->year - 4; $y--)
            <option value="{{ $y }}" @selected($year === $y)>{{ $y }}</option>
        @endfor
    </select>
</form>

@php
    $totalRevenue = $months->sum('revenue');
    $totalExpenses = $months->sum('expenses');
    $totalProfit = $totalRevenue - $totalExpenses;
@endphp

<div class="grid grid-cols-3 gap-4 mb-6">
    @include('admin.partials._stat-card', ['label' => 'Total Revenue ' . $year, 'value' => '৳' . number_format($totalRevenue, 0), 'icon' => 'trending-up', 'color' => 'green'])
    @include('admin.partials._stat-card', ['label' => 'Total Expenses', 'value' => '৳' . number_format($totalExpenses, 0), 'icon' => 'trending-down', 'color' => 'red'])
    @include('admin.partials._stat-card', ['label' => 'Net Profit', 'value' => '৳' . number_format($totalProfit, 0), 'icon' => $totalProfit >= 0 ? 'piggy-bank' : 'alert-triangle', 'color' => $totalProfit >= 0 ? 'blue' : 'red'])
</div>

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 mb-6">
    <h2 class="font-semibold text-gray-900 dark:text-white mb-4">Monthly Revenue vs Expenses ({{ $year }})</h2>
    <canvas id="revChart" height="110"></canvas>
</div>

<div class="grid lg:grid-cols-2 gap-6">
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-gray-700"><h2 class="font-semibold text-gray-900 dark:text-white">Month-wise Breakdown</h2></div>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                <th class="text-left px-4 py-2.5 font-medium">Month</th>
                <th class="text-right px-4 py-2.5 font-medium">Revenue</th>
                <th class="text-right px-4 py-2.5 font-medium">Expenses</th>
                <th class="text-right px-4 py-2.5 font-medium">Profit</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach($months as $m)
                    <tr>
                        <td class="px-4 py-2.5 font-medium">{{ $m['month'] }}</td>
                        <td class="px-4 py-2.5 text-right text-emerald-600">৳{{ number_format($m['revenue'], 0) }}</td>
                        <td class="px-4 py-2.5 text-right text-rose-600">৳{{ number_format($m['expenses'], 0) }}</td>
                        <td class="px-4 py-2.5 text-right font-semibold {{ $m['profit'] >= 0 ? 'text-gray-900 dark:text-white' : 'text-rose-600' }}">৳{{ number_format($m['profit'], 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
        <h2 class="font-semibold text-gray-900 dark:text-white mb-4">Expenses by Category</h2>
        @if($byCategory->isEmpty())
            <p class="text-sm text-gray-400">No expenses recorded in {{ $year }}.</p>
        @else
            <canvas id="expChart" height="220"></canvas>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
new Chart(document.getElementById('revChart'), {
    type: 'line',
    data: {
        labels: {!! json_encode($months->pluck('month')) !!},
        datasets: [
            { label: 'Revenue', data: {!! json_encode($months->pluck('revenue')) !!}, borderColor: '#10b981', backgroundColor: 'rgba(16,185,129,.1)', fill: true, tension: .35 },
            { label: 'Expenses', data: {!! json_encode($months->pluck('expenses')) !!}, borderColor: '#f43f5e', backgroundColor: 'rgba(244,63,94,.1)', fill: true, tension: .35 }
        ]
    },
    options: { scales: { y: { beginAtZero: true } } }
});
@if($byCategory->isNotEmpty())
new Chart(document.getElementById('expChart'), {
    type: 'doughnut',
    data: {
        labels: {!! json_encode($byCategory->keys()) !!},
        datasets: [{ data: {!! json_encode($byCategory->values()) !!},
            backgroundColor: ['#0ea5e9','#10b981','#f59e0b','#f43f5e','#8b5cf6','#06b6d4','#84cc16','#f97316','#64748b'] }]
    }
});
@endif
</script>
@endpush
