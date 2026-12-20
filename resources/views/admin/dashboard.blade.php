@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<!-- Main Dashboard Layout -->
<div class="space-y-6">
    <!-- Stats Cards Row 1: Customers -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-4" x-data="{ refresh() { $wire.refresh() } }">
        @php
            $stats = [
                ['label' => 'Total Customers', 'value' => $customerStats['total'] ?? 0, 'icon' => 'users', 'color' => 'blue', 'route' => 'admin.customers.index', 'params' => []],
                ['label' => 'Active', 'value' => $customerStats['active'] ?? 0, 'icon' => 'user-check', 'color' => 'green', 'route' => 'admin.customers.index', 'params' => ['tab' => 'active']],
                ['label' => 'Online', 'value' => $customerStats['online'] ?? 0, 'icon' => 'wifi', 'color' => 'emerald', 'route' => 'admin.customers.index', 'params' => ['tab' => 'online']],
                ['label' => 'Expired', 'value' => $customerStats['expired'] ?? 0, 'icon' => 'alert-triangle', 'color' => 'orange', 'route' => 'admin.customers.index', 'params' => ['tab' => 'expired']],
                ['label' => 'Suspended', 'value' => $customerStats['suspended'] ?? 0, 'icon' => 'user-x', 'color' => 'red', 'route' => 'admin.customers.index', 'params' => ['tab' => 'suspended']],
            ];
        @endphp

        @foreach($stats as $stat)
            <a href="{{ route($stat['route'], $stat['params']) }}" class="block group">
                <div class="bg-slate-900/60 backdrop-blur-lg rounded-2xl border border-slate-700/50 p-5 hover:border-cyan-500/50 transition-all hover:shadow-[0_0_20px_-5px_rgba(6,182,212,0.3)]">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm font-medium text-slate-400">{{ $stat['label'] }}</p>
                            <p class="text-3xl font-bold text-white mt-1">{{ number_format($stat['value']) }}</p>
                        </div>
                        <div class="w-12 h-12 rounded-xl bg-{{$stat['color']}}-900/30 flex items-center justify-center">
                            <i data-lucide="{{ $stat['icon'] }}" class="w-6 h-6 text-{{$stat['color']}}-400"></i>
                        </div>
                    </div>
                </div>
            </a>
        @endforeach
    </div>

    <!-- Stats Cards Row 2: Billing & Network -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-5 gap-4">
        @php
            $billing = [
                ['label' => 'Today\'s Collection', 'value' => '৳' . number_format($billingStats['today_collection'] ?? 0, 0), 'icon' => 'dollar-sign', 'color' => 'green'],
                ['label' => 'Monthly Collection', 'value' => '৳' . number_format($billingStats['monthly_collection'] ?? 0, 0), 'icon' => 'credit-card', 'color' => 'blue'],
                ['label' => 'Total Outstanding', 'value' => '৳' . number_format($billingStats['total_due'] ?? 0, 0), 'icon' => 'alert-circle', 'color' => 'red'],
                ['label' => 'Advance Balance', 'value' => '৳' . number_format($billingStats['advance_total'] ?? 0, 0), 'icon' => 'piggy-bank', 'color' => 'purple'],
                ['label' => 'Monthly Profit', 'value' => '৳' . number_format($billingStats['monthly_profit'] ?? 0, 0), 'icon' => 'trending-up', 'color' => 'emerald'],
            ];
        @endphp

        @foreach($billing as $stat)
            <div class="bg-slate-900/60 backdrop-blur-lg rounded-2xl border border-slate-700/50 p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-400">{{ $stat['label'] }}</p>
                        <p class="text-3xl font-bold text-white mt-1">{{ $stat['value'] }}</p>
                    </div>
                    <div class="w-12 h-12 rounded-xl bg-{{$stat['color']}}-900/30 flex items-center justify-center">
                        <i data-lucide="{{ $stat['icon'] }}" class="w-6 h-6 text-{{$stat['color']}}-400"></i>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Charts and Special Tables (As per Images) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Sales Analytics Chart (Left 2 columns) -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-slate-900/60 backdrop-blur-lg rounded-2xl border border-slate-700/50 p-5">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-semibold text-white">Sales Analytics</h3>
                    <div class="flex gap-2">
                        <button class="p-1.5 rounded bg-slate-800 text-slate-400 hover:text-white"><i data-lucide="menu" class="w-4 h-4"></i></button>
                    </div>
                </div>
                <canvas id="salesAnalyticsChart" height="280"></canvas>
            </div>

            <!-- Upcoming Expire & Latest Expired -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Upcoming Expire -->
                <div class="bg-slate-900/60 backdrop-blur-lg rounded-2xl border border-slate-700/50 overflow-hidden">
                    <div class="p-4 border-b border-slate-700/50 flex items-center justify-between bg-slate-800/30">
                        <h3 class="font-semibold text-white">Upcoming Expire</h3>
                        <div class="flex gap-2 text-slate-500">
                            <i data-lucide="rotate-cw" class="w-4 h-4 cursor-pointer hover:text-cyan-400"></i>
                            <i data-lucide="minus" class="w-4 h-4 cursor-pointer"></i>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-slate-400 uppercase bg-slate-800/50">
                                <tr>
                                    <th class="px-4 py-2">Username</th>
                                    <th class="px-4 py-2">Bill</th>
                                    <th class="px-4 py-2">Expire Time</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-700/50">
                                @forelse($upcomingExpires as $customer)
                                    <tr class="hover:bg-slate-800/30">
                                        <td class="px-4 py-3 text-cyan-400 font-medium">{{ $customer->username }}</td>
                                        <td class="px-4 py-3 text-slate-300">{{ $customer->package->price ?? 0 }}</td>
                                        <td class="px-4 py-3 text-slate-400">{{ $customer->expiration_date->format('d-m-y H:i') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="px-4 py-8 text-center text-slate-500 italic">No data found</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Latest Expired -->
                <div class="bg-slate-900/60 backdrop-blur-lg rounded-2xl border border-slate-700/50 overflow-hidden">
                    <div class="p-4 border-b border-slate-700/50 flex items-center justify-between bg-slate-800/30">
                        <h3 class="font-semibold text-white">Latest Expired</h3>
                        <div class="flex gap-2 text-slate-500">
                            <i data-lucide="rotate-cw" class="w-4 h-4 cursor-pointer hover:text-cyan-400"></i>
                            <i data-lucide="minus" class="w-4 h-4 cursor-pointer"></i>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-slate-400 uppercase bg-slate-800/50">
                                <tr>
                                    <th class="px-4 py-2">Username</th>
                                    <th class="px-4 py-2">Bill</th>
                                    <th class="px-4 py-2">Expire Time</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-700/50">
                                @forelse($latestExpired as $customer)
                                    <tr class="hover:bg-slate-800/30">
                                        <td class="px-4 py-3 text-cyan-400 font-medium">{{ $customer->username }}</td>
                                        <td class="px-4 py-3 text-slate-300">{{ $customer->package->price ?? 0 }}</td>
                                        <td class="px-4 py-3 text-slate-400">{{ $customer->expiration_date->format('d-m-y H:i') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="px-4 py-8 text-center text-slate-500 italic">No data found</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side: Top Due & Other Info -->
        <div class="space-y-6">
            <!-- Top Due -->
            <div class="bg-slate-900/60 backdrop-blur-lg rounded-2xl border border-slate-700/50 overflow-hidden">
                <div class="p-4 border-b border-slate-700/50 flex items-center justify-between bg-slate-800/30">
                    <h3 class="font-semibold text-white">Top Due</h3>
                    <div class="flex gap-2 text-slate-500">
                        <i data-lucide="rotate-cw" class="w-4 h-4 cursor-pointer hover:text-cyan-400"></i>
                        <i data-lucide="minus" class="w-4 h-4 cursor-pointer"></i>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-slate-400 uppercase bg-slate-800/50">
                            <tr>
                                <th class="px-4 py-2">Username</th>
                                <th class="px-4 py-2">M.Bill</th>
                                <th class="px-4 py-2">Due</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-700/50">
                            @forelse($topDue as $customer)
                                <tr class="hover:bg-slate-800/30">
                                    <td class="px-4 py-3 text-cyan-400 font-medium">{{ $customer->username }}</td>
                                    <td class="px-4 py-3 text-slate-300">{{ $customer->package->price ?? 0 }}</td>
                                    <td class="px-4 py-3 text-red-400 font-semibold">{{ $customer->previous_due }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-4 py-8 text-center text-slate-500 italic">No data found</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Routers / OLT Summary (Optional from previous turns) -->
            <div class="bg-slate-900/60 backdrop-blur-lg rounded-2xl border border-slate-700/50 p-5">
                <h3 class="text-sm font-semibold text-slate-400 uppercase tracking-wider mb-4">Network Summary</h3>
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-indigo-900/30 flex items-center justify-center text-indigo-400">
                                <i data-lucide="server" class="w-4 h-4"></i>
                            </div>
                            <span class="text-sm text-slate-300">Routers</span>
                        </div>
                        <span class="text-sm font-bold text-white">{{ $networkStats['routers_online'] }}/{{ $networkStats['routers_total'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-cyan-900/30 flex items-center justify-center text-cyan-400">
                                <i data-lucide="hard-drive" class="w-4 h-4"></i>
                            </div>
                            <span class="text-sm text-slate-300">OLTs</span>
                        </div>
                        <span class="text-sm font-bold text-white">{{ $networkStats['olt_online'] }}/{{ $networkStats['olt_total'] }}</span>
                    </div>
                </div>
            </div>
        </div>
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

    // Sales Analytics Chart
    new Chart(document.getElementById('salesAnalyticsChart'), {
        type: 'bar',
        data: {
            labels: @json($charts['daily_collection']['labels']),
            datasets: [{
                label: 'Sales',
                data: @json($charts['daily_collection']['data']),
                backgroundColor: '#0ea5e9',
                borderRadius: 4,
            }, {
                label: 'User',
                data: @json($charts['customer_growth']['data']),
                backgroundColor: '#f43f5e',
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    align: 'end',
                    labels: { color: '#94a3b8', usePointStyle: true, boxWidth: 8 }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(255, 255, 255, 0.05)' },
                    ticks: { color: '#94a3b8' }
                },
                x: {
                    grid: { display: false },
                    ticks: { color: '#94a3b8', maxRotation: 45, minRotation: 45 }
                }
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