@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<!-- Stats Cards Row 1: Customers -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-4 mb-6" x-data="{ refresh() { $wire.refresh() } }">
    @php
        $stats = [
            ['label' => 'Total Customers', 'value' => $customerStats['total'], 'icon' => 'users', 'color' => 'blue', 'route' => 'admin.customers.index', 'params' => []],
            ['label' => 'Active', 'value' => $customerStats['active'], 'icon' => 'user-check', 'color' => 'green', 'route' => 'admin.customers.index', 'params' => ['tab' => 'active']],
            ['label' => 'Online', 'value' => $customerStats['online'], 'icon' => 'wifi', 'color' => 'emerald', 'route' => 'admin.customers.index', 'params' => ['tab' => 'online']],
            ['label' => 'Expired', 'value' => $customerStats['expired'], 'icon' => 'alert-triangle', 'color' => 'orange', 'route' => 'admin.customers.index', 'params' => ['tab' => 'expired']],
            ['label' => 'Suspended', 'value' => $customerStats['suspended'], 'icon' => 'user-x', 'color' => 'red', 'route' => 'admin.customers.index', 'params' => ['tab' => 'suspended']],
        ];
    @endphp

    @foreach($stats as $stat)
        <a href="{{ route($stat['route'], $stat['params']) }}" class="block group">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 hover:border-primary-300 dark:hover:border-primary-700 transition-colors">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $stat['label'] }}</p>
                        <p class="text-3xl font-bold text-gray-900 dark:text-white mt-1">{{ number_format($stat['value']) }}</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-{{$stat['color']}}-100 dark:bg-{{$stat['color']}}-900/30 flex items-center justify-center">
                        <i data-lucide="{{ $stat['icon'] }}" class="w-6 h-6 text-{{$stat['color']}}-600 dark:text-{{$stat['color']}}-400"></i>
                    </div>
                </div>
                <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between">
                    <span class="text-xs text-gray-500 dark:text-gray-400">Click for details</span>
                    <i data-lucide="arrow-right" class="w-4 h-4 text-gray-400 group-hover:text-primary-600 transition-colors"></i>
                </div>
            </div>
        </a>
    @endforeach
</div>

<!-- Stats Cards Row 2: Billing -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-4 mb-6">
    @php
        $billing = [
            ['label' => 'Today\'s Collection', 'value' => '৳' . number_format($billingStats['today_collection'], 2), 'icon' => 'dollar-sign', 'color' => 'green'],
            ['label' => 'Monthly Collection', 'value' => '৳' . number_format($billingStats['monthly_collection'], 2), 'icon' => 'credit-card', 'color' => 'blue'],
            ['label' => 'Total Outstanding', 'value' => '৳' . number_format($billingStats['total_due'], 2), 'icon' => 'alert-circle', 'color' => 'red'],
            ['label' => 'Advance Balance', 'value' => '৳' . number_format($billingStats['advance_total'], 2), 'icon' => 'piggy-bank', 'color' => 'purple'],
            ['label' => 'Monthly Profit', 'value' => '৳' . number_format($billingStats['monthly_profit'], 2), 'icon' => 'trending-up', 'color' => 'emerald'],
        ];
    @endphp

    @foreach($billing as $stat)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $stat['label'] }}</p>
                    <p class="text-3xl font-bold text-gray-900 dark:text-white mt-1">{{ $stat['value'] }}</p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-{{$stat['color']}}-100 dark:bg-{{$stat['color']}}-900/30 flex items-center justify-center">
                    <i data-lucide="{{ $stat['icon'] }}" class="w-6 h-6 text-{{$stat['color']}}-600 dark:text-{{$stat['color']}}-400"></i>
                </div>
            </div>
        </div>
    @endforeach
</div>

<!-- Stats Cards Row 3: Network -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-4 mb-6">
    @php
        $network = [
            ['label' => 'Routers Online', 'value' => $networkStats['routers_online'] . '/' . $networkStats['routers_total'], 'icon' => 'server', 'color' => 'indigo'],
            ['label' => 'OLT Online', 'value' => $networkStats['olt_online'] . '/' . $networkStats['olt_total'], 'icon' => 'hard-drive', 'color' => 'cyan'],
            ['label' => 'ONU Online', 'value' => $networkStats['onu_online'] . '/' . $networkStats['onu_total'], 'icon' => 'cpu', 'color' => 'violet'],
        ];
    @endphp

    @foreach($network as $stat)
        <a href="#" class="block">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $stat['label'] }}</p>
                        <p class="text-3xl font-bold text-gray-900 dark:text-white mt-1">{{ $stat['value'] }}</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-{{$stat['color']}}-100 dark:bg-{{$stat['color']}}-900/30 flex items-center justify-center">
                        <i data-lucide="{{ $stat['icon'] }}" class="w-6 h-6 text-{{$stat['color']}}-600 dark:text-{{$stat['color']}}-400"></i>
                    </div>
                </div>
            </div>
        </a>
    @endforeach
</div>

<!-- Charts Row -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Daily Collection -->
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center justify-between">
            Daily Collection (Last 14 Days)
            <span class="text-xs text-gray-500 dark:text-gray-400" id="chartTimestamp">Updated: {{ now()->format('h:i:s A') }}</span>
        </h3>
        <canvas id="dailyCollectionChart" height="300"></canvas>
    </div>

    <!-- Monthly Revenue -->
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Monthly Revenue (This Year)</h3>
        <canvas id="monthlyRevenueChart" height="300"></canvas>
    </div>

    <!-- Customer Growth -->
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Customer Growth (Last 14 Days)</h3>
        <canvas id="customerGrowthChart" height="300"></canvas>
    </div>

    <!-- Package Distribution -->
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Package Distribution</h3>
        <canvas id="packageDistributionChart" height="300"></canvas>
    </div>
</div>

<!-- Recent Activity -->
<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
    <div class="p-5 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Recent Payments</h3>
        <a href="{{ route('admin.payments.index') }}" class="text-sm text-primary-600 hover:underline">View All</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Payment #</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Customer</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Amount</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Method</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Collector</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach($recentPayments ?? \App\Models\Payment::with('customer', 'collector')->latest()->limit(10)->get() as $payment)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-white">{{ $payment->payment_number }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700 dark:text-gray-300">{{ $payment->customer->full_name }} <span class="text-gray-400">({{ $payment->customer->customer_id }})</span></td>
                        <td class="px-4 py-3 text-sm font-semibold text-gray-900 dark:text-white">৳{{ number_format($payment->amount, 2) }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400 capitalize">{{ $payment->payment_method }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">{{ $payment->payment_date->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">{{ $payment->collector->name ?? 'N/A' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const colors = {
        primary: '#0ea5e9',
        green: '#22c55e',
        red: '#ef4444',
        orange: '#f97316',
        purple: '#a855f7',
    };

    // Daily Collection Chart
    new Chart(document.getElementById('dailyCollectionChart'), {
        type: 'line',
        data: {
            labels: @json($charts['daily_collection']['labels']),
            datasets: [{
                label: 'Collection (BDT)',
                data: @json($charts['daily_collection']['data']),
                borderColor: colors.primary,
                backgroundColor: 'rgba(14, 165, 233, 0.1)',
                fill: true,
                tension: 0.3,
                pointRadius: 4,
                pointHoverRadius: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
                x: { grid: { display: false } }
            }
        }
    });

    // Monthly Revenue Chart
    new Chart(document.getElementById('monthlyRevenueChart'), {
        type: 'bar',
        data: {
            labels: @json($charts['monthly_revenue']['labels']),
            datasets: [{
                label: 'Revenue (BDT)',
                data: @json($charts['monthly_revenue']['data']),
                backgroundColor: 'rgba(14, 165, 233, 0.8)',
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
                x: { grid: { display: false } }
            }
        }
    });

    // Customer Growth Chart
    new Chart(document.getElementById('customerGrowthChart'), {
        type: 'line',
        data: {
            labels: @json($charts['customer_growth']['labels']),
            datasets: [{
                label: 'New Customers',
                data: @json($charts['customer_growth']['data']),
                borderColor: colors.green,
                backgroundColor: 'rgba(34, 197, 94, 0.1)',
                fill: true,
                tension: 0.3,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
                x: { grid: { display: false } }
            }
        }
    });

    // Package Distribution Chart (Doughnut)
    new Chart(document.getElementById('packageDistributionChart'), {
        type: 'doughnut',
        data: {
            labels: @json($charts['package_distribution']['labels']),
            datasets: [{
                data: @json($charts['package_distribution']['data']),
                backgroundColor: [
                    '#0ea5e9', '#22c55e', '#f97316', '#a855f7', '#ec4899', '#06b6d4'
                ],
                borderWidth: 0,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { 
                legend: { position: 'bottom', labels: { padding: 15, usePointStyle: true } } 
            },
            cutout: '65%',
        }
    });
</script>
@endpush
@endsection