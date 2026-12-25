@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6" x-data="{ tab: {} }">
    <div class="flex flex-wrap justify-end items-center gap-3 text-sm font-medium">
        <span class="rounded-full px-4 py-2" style="background:#fbbf24;color:#422006" title="Available SMS credits">
            SMS <strong class="ml-1">{{ number_format(auth()->user()->sms_limit ?? 0) }}</strong>
        </span>
        <span class="rounded-full px-4 py-2" style="background:#67e8f9;color:#083344">
            Balance <strong class="ml-1">৳{{ number_format(auth()->user()->balance ?? 0, 2) }}</strong>
        </span>
        <button type="button" onclick="location.reload()" aria-label="Refresh dashboard" class="rounded-lg bg-sky-600 text-white p-2"><i data-lucide="refresh-cw" class="w-4 h-4"></i></button>
    </div>

    {{-- ===================== ROW 1: Stat Cards ===================== --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3">
        @foreach($statCards as $card)
        <div class="bg-white dark:bg-slate-800/70 rounded-xl border border-slate-200 dark:border-slate-700/50 p-3 flex items-center gap-3 shadow-sm hover:shadow-md transition-shadow">
            <div class="w-10 h-10 rounded-lg bg-{{ $card['color'] }}-500 flex items-center justify-center flex-shrink-0">
                <i data-lucide="{{ $card['icon'] }}" class="w-5 h-5 text-white"></i>
            </div>
            <div class="flex-1 min-w-0 text-right">
                <p class="text-lg font-bold text-slate-800 dark:text-white leading-tight truncate">
                    @if($card['isMoney'] ?? false)
                        ৳{{ number_format($card['value'], 2) }}
                    @else
                        {{ number_format($card['value']) }}
                    @endif
                </p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $card['label'] }}</p>
            </div>
        </div>
        @endforeach
    </div>

    {{-- ===================== ROW 2: Due Expiry List + Total Recharge ===================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Due Expiry List --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700/50 overflow-hidden shadow-sm">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-700/50 flex items-center justify-between">
                <h3 class="font-semibold text-slate-800 dark:text-white">Due Expiry List</h3>
                <div class="flex gap-1.5">
                    @foreach([10, 20, 30] as $d)
                    <button @click="tab.dueExpiry = {{ $d }}"
                        :class="tab.dueExpiry === {{ $d }} ? 'bg-blue-500 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'"
                        class="px-3 py-1 rounded-md text-xs font-semibold transition-colors">{{ $d }}</button>
                    @endforeach
                </div>
            </div>
            <div class="overflow-x-auto max-h-[320px] overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 text-xs uppercase">
                        <tr>
                            <th class="text-left px-4 py-2.5 font-semibold">SL</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Package</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Customer</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Expiry</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Amount</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse($dueExpiry->take(10) as $i => $c)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-2.5 text-slate-500">{{ $i + 1 }}</td>
                            <td class="px-4 py-2.5 font-mono text-xs text-blue-500">{{ $c->package->name ?? '—' }}</td>
                            <td class="px-4 py-2.5">
                                <div class="font-medium text-slate-700 dark:text-slate-200">{{ $c->full_name }}</div>
                                <div class="text-xs text-slate-400 font-mono">{{ $c->customer_id }}</div>
                            </td>
                            <td class="px-4 py-2.5 text-xs text-slate-500 dark:text-slate-400">{{ $c->expiration_date?->format('d-m-Y H:i') }}</td>
                            <td class="px-4 py-2.5 font-semibold text-slate-700 dark:text-slate-200">৳{{ number_format($c->monthly_bill ?? 0) }}</td>
                            <td class="px-4 py-2.5">
                                @if($c->expiration_date && $c->expiration_date->isPast())
                                <span class="px-2 py-1 rounded-full text-[11px] font-bold bg-rose-100 dark:bg-rose-500/15 text-rose-600 dark:text-rose-400">Expire Now</span>
                                @elseif($c->expiration_date && $c->expiration_date->diffInDays(today()) <= 3)
                                <span class="px-2 py-1 rounded-full text-[11px] font-bold bg-amber-100 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400">Expiring</span>
                                @else
                                <span class="px-2 py-1 rounded-full text-[11px] font-bold bg-emerald-100 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">Active</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400 text-sm">No data found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Total Recharge --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700/50 overflow-hidden shadow-sm">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-700/50 flex items-center justify-between">
                <h3 class="font-semibold text-slate-800 dark:text-white">Total Recharge</h3>
                <div class="flex gap-1.5">
                    @foreach(['Today', 'Month', 'Year'] as $t)
                    <button @click="tab.recharge = '{{ $t }}'"
                        :class="tab.recharge === '{{ $t }}' ? 'bg-blue-500 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'"
                        class="px-3 py-1 rounded-md text-xs font-semibold transition-colors">{{ $t }}</button>
                    @endforeach
                </div>
            </div>
            <div class="overflow-x-auto max-h-[320px] overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 text-xs uppercase">
                        <tr>
                            <th class="text-left px-4 py-2.5 font-semibold">SL</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Customer</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Amount</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Method</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse($totalRecharge->take(15) as $i => $p)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-2.5 text-slate-500">{{ $i + 1 }}</td>
                            <td class="px-4 py-2.5">
                                <div class="font-medium text-slate-700 dark:text-slate-200">{{ $p->customer?->full_name ?? '—' }}</div>
                                <div class="text-xs text-slate-400 font-mono">{{ $p->customer?->customer_id ?? '' }}</div>
                            </td>
                            <td class="px-4 py-2.5 font-semibold text-emerald-600 dark:text-emerald-400">৳{{ number_format($p->amount, 2) }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-500 dark:text-slate-400 capitalize">{{ str_replace('_', ' ', $p->payment_method) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400 text-sm">No data found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ===================== ROW 3: Sales Analytics + Customer Growth + Package Distribution ===================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Sales Analytics --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700/50 p-5 shadow-sm">
            <h3 class="font-semibold text-slate-800 dark:text-white mb-4">Sales Analytics</h3>
            <div class="relative h-[220px]">
                <canvas id="salesAnalyticsChart"></canvas>
            </div>
        </div>

        {{-- Customer Growth --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700/50 p-5 shadow-sm">
            <h3 class="font-semibold text-slate-800 dark:text-white mb-4">Customer Growth</h3>
            <div class="relative h-[220px]">
                <canvas id="customerGrowthChart"></canvas>
            </div>
        </div>

        {{-- Package Distribution --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700/50 p-5 shadow-sm">
            <h3 class="font-semibold text-slate-800 dark:text-white mb-4">Package Distribution</h3>
            <div class="relative h-[220px] flex items-center justify-center">
                <canvas id="packageDistributionChart"></canvas>
            </div>
        </div>
    </div>

    {{-- ===================== ROW 4: Monthly Revenue + Collection Summary ===================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Monthly Revenue --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700/50 p-5 shadow-sm">
            <h3 class="font-semibold text-slate-800 dark:text-white mb-4">Monthly Revenue</h3>
            <div class="relative h-[220px]">
                <canvas id="monthlyRevenueChart"></canvas>
            </div>
        </div>

        {{-- Collection Summary --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700/50 p-5 shadow-sm">
            <h3 class="font-semibold text-slate-800 dark:text-white mb-4">Collection Summary</h3>
            <div class="grid grid-cols-3 gap-4">
                @foreach($collectionSummary as $cs)
                <div class="flex flex-col items-center">
                    <div class="relative w-28 h-28">
                        <svg class="w-28 h-28 transform -rotate-90" viewBox="0 0 100 100">
                            <circle cx="50" cy="50" r="42" fill="none" stroke="currentColor"
                                class="text-slate-100 dark:text-slate-800" stroke-width="8"/>
                            <circle cx="50" cy="50" r="42" fill="none"
                                stroke="{{ $cs['color'] }}" stroke-width="8" stroke-linecap="round"
                                stroke-dasharray="{{ 2 * 3.14159 * 42 }}"
                                stroke-dashoffset="{{ 2 * 3.14159 * 42 * (1 - min($cs['value'] / max($cs['target'], 1), 1)) }}"/>
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span class="text-lg font-bold text-slate-800 dark:text-white">৳{{ number_format($cs['value']) }}</span>
                        </div>
                    </div>
                    <span class="mt-2 text-sm font-medium text-slate-500 dark:text-slate-400">{{ $cs['label'] }}</span>
                </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ===================== ROW 5: Latest Recharge + Customer Activity ===================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Latest Recharge --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700/50 overflow-hidden shadow-sm">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-700/50">
                <h3 class="font-semibold text-slate-800 dark:text-white">Latest Recharge</h3>
            </div>
            <div class="overflow-x-auto max-h-[320px] overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 text-xs uppercase">
                        <tr>
                            <th class="text-left px-4 py-2.5 font-semibold">SL</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Customer</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Amount</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Method</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse($latestRecharge as $i => $p)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-2.5 text-slate-500">{{ $i + 1 }}</td>
                            <td class="px-4 py-2.5">
                                <div class="font-medium text-slate-700 dark:text-slate-200">{{ $p->customer?->full_name ?? '—' }}</div>
                                <div class="text-xs text-slate-400 font-mono">{{ $p->customer?->customer_id ?? '' }}</div>
                            </td>
                            <td class="px-4 py-2.5 font-semibold text-emerald-600 dark:text-emerald-400">৳{{ number_format($p->amount, 2) }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-500 dark:text-slate-400 capitalize">{{ str_replace('_', ' ', $p->payment_method) }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-500 dark:text-slate-400">{{ $p->payment_date?->format('d/m/Y') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400 text-sm">No data found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Customer Activity --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700/50 overflow-hidden shadow-sm">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-700/50">
                <h3 class="font-semibold text-slate-800 dark:text-white">Customer Activity</h3>
            </div>
            <div class="overflow-x-auto max-h-[320px] overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 text-xs uppercase">
                        <tr>
                            <th class="text-left px-4 py-2.5 font-semibold">Customer</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Last Login</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Last Logout</th>
                            <th class="text-left px-4 py-2.5 font-semibold">Activity</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse($customerActivity as $a)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-2.5">
                                <div class="font-medium text-slate-700 dark:text-slate-200">{{ $a->full_name }}</div>
                                <div class="text-xs text-slate-400 font-mono">{{ $a->customer_id }}</div>
                            </td>
                            <td class="px-4 py-2.5 text-xs text-slate-500 dark:text-slate-400">{{ $a->connected_at }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-500 dark:text-slate-400">{{ $a->disconnected_at ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-500 dark:text-slate-400">
                                @if($a->uptime_seconds)
                                    {{ floor($a->uptime_seconds / 60) }}m {{ $a->uptime_seconds % 60 }}s
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400 text-sm">No data found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ===================== ROW 6: Top 50 Due Clients + Expire Soon Clients ===================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Top 50 Due Clients --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700/50 overflow-hidden shadow-sm">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-700/50 flex items-center justify-between">
                <h3 class="font-semibold text-slate-800 dark:text-white">Top 50 Due Clients</h3>
                <div class="flex gap-1.5">
                    @foreach([10, 20, 30] as $d)
                    <button @click="tab.topDue = {{ $d }}"
                        :class="tab.topDue === {{ $d }} ? 'bg-blue-500 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'"
                        class="px-3 py-1 rounded-md text-xs font-semibold transition-colors">{{ $d }}</button>
                    @endforeach
                </div>
            </div>
            <div class="overflow-x-auto max-h-[320px] overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 text-xs uppercase">
                        <tr>
                            <th class="text-left px-3 py-2.5 font-semibold">SL</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Customer</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Due</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Package</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Phone</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Expiry</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse($topDueClients->take(10) as $i => $c)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-3 py-2.5 text-slate-500">{{ $i + 1 }}</td>
                            <td class="px-3 py-2.5">
                                <div class="font-medium text-slate-700 dark:text-slate-200 text-xs">{{ $c->full_name }}</div>
                                <div class="text-[11px] text-slate-400 font-mono">{{ $c->customer_id }}</div>
                            </td>
                            <td class="px-3 py-2.5 font-semibold text-rose-500 text-xs">৳{{ number_format($c->previous_due) }}</td>
                            <td class="px-3 py-2.5 text-xs text-blue-500 font-mono">{{ $c->package->name ?? '—' }}</td>
                            <td class="px-3 py-2.5 text-xs text-slate-500 dark:text-slate-400">{{ $c->phone_primary ?? '—' }}</td>
                            <td class="px-3 py-2.5 text-[11px] text-slate-500 dark:text-slate-400">{{ $c->expiration_date?->format('d/m/Y') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400 text-sm">No data found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Expire Soon Clients --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700/50 overflow-hidden shadow-sm">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-700/50 flex items-center justify-between">
                <h3 class="font-semibold text-slate-800 dark:text-white">Expire Soon Clients</h3>
                <div class="flex gap-1.5">
                    @foreach([10, 20, 30] as $d)
                    <button @click="tab.expireSoon = {{ $d }}"
                        :class="tab.expireSoon === {{ $d }} ? 'bg-blue-500 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400'"
                        class="px-3 py-1 rounded-md text-xs font-semibold transition-colors">{{ $d }}</button>
                    @endforeach
                </div>
            </div>
            <div class="overflow-x-auto max-h-[320px] overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 text-xs uppercase">
                        <tr>
                            <th class="text-left px-3 py-2.5 font-semibold">SL</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Customer</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Due</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Package</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Phone</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Expiry</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse($expireSoonClients->take(10) as $i => $c)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-3 py-2.5 text-slate-500">{{ $i + 1 }}</td>
                            <td class="px-3 py-2.5">
                                <div class="font-medium text-slate-700 dark:text-slate-200 text-xs">{{ $c->full_name }}</div>
                                <div class="text-[11px] text-slate-400 font-mono">{{ $c->customer_id }}</div>
                            </td>
                            <td class="px-3 py-2.5 font-semibold text-rose-500 text-xs">৳{{ number_format($c->previous_due) }}</td>
                            <td class="px-3 py-2.5 text-xs text-blue-500 font-mono">{{ $c->package->name ?? '—' }}</td>
                            <td class="px-3 py-2.5 text-xs text-slate-500 dark:text-slate-400">{{ $c->phone_primary ?? '—' }}</td>
                            <td class="px-3 py-2.5 text-[11px] text-slate-500 dark:text-slate-400">{{ $c->expiration_date?->format('d/m/Y') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400 text-sm">No data found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ===================== ROW 7: Monthly Sales + Monthly Sales with Due ===================== --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Monthly Sales --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700/50 overflow-hidden shadow-sm">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-700/50">
                <h3 class="font-semibold text-slate-800 dark:text-white">Monthly Sales</h3>
            </div>
            <div class="overflow-x-auto max-h-[320px] overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 text-xs uppercase">
                        <tr>
                            <th class="text-left px-3 py-2.5 font-semibold">Date</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Amount</th>
                            <th class="text-left px-3 py-2.5 font-semibold">New User</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Expiry</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Due</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Recharge</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse($monthlySales as $s)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-3 py-2.5 text-xs text-slate-500 dark:text-slate-400 font-mono">{{ $s['date'] }}</td>
                            <td class="px-3 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200">৳{{ number_format($s['amount']) }}</td>
                            <td class="px-3 py-2.5 text-xs text-slate-500 dark:text-slate-400">{{ $s['new_user'] }}</td>
                            <td class="px-3 py-2.5 text-xs text-slate-500 dark:text-slate-400">{{ $s['expiry'] }}</td>
                            <td class="px-3 py-2.5 text-xs text-rose-500">৳{{ number_format($s['due']) }}</td>
                            <td class="px-3 py-2.5 text-xs text-emerald-500">{{ $s['recharge'] }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400 text-sm">No data found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Monthly Sales with Due --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700/50 overflow-hidden shadow-sm">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-700/50">
                <h3 class="font-semibold text-slate-800 dark:text-white">Monthly Sales with Due</h3>
            </div>
            <div class="overflow-x-auto max-h-[320px] overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 text-slate-500 dark:text-slate-400 text-xs uppercase">
                        <tr>
                            <th class="text-left px-3 py-2.5 font-semibold">Date</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Amount</th>
                            <th class="text-left px-3 py-2.5 font-semibold">New User</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Expiry</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Due</th>
                            <th class="text-left px-3 py-2.5 font-semibold">Recharge</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse($monthlySalesWithDue as $s)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="px-3 py-2.5 text-xs text-slate-500 dark:text-slate-400 font-mono">{{ $s['date'] }}</td>
                            <td class="px-3 py-2.5 text-xs font-semibold text-slate-700 dark:text-slate-200">৳{{ number_format($s['amount']) }}</td>
                            <td class="px-3 py-2.5 text-xs text-slate-500 dark:text-slate-400">{{ $s['new_user'] }}</td>
                            <td class="px-3 py-2.5 text-xs text-slate-500 dark:text-slate-400">{{ $s['expiry'] }}</td>
                            <td class="px-3 py-2.5 text-xs text-rose-500">৳{{ number_format($s['due']) }}</td>
                            <td class="px-3 py-2.5 text-xs text-emerald-500">{{ $s['recharge'] }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400 text-sm">No data found</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ===================== ROW 8: Sales & User Growth ===================== --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-700/50 p-5 shadow-sm">
        <h3 class="font-semibold text-slate-800 dark:text-white mb-4">Sales & User Growth</h3>
        <div class="relative h-[300px]">
            <canvas id="salesUserGrowthChart"></canvas>
        </div>
    </div>

</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const isDark = document.documentElement.classList.contains('dark');
    const gridColor = isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.05)';
    const tickColor = isDark ? '#94a3b8' : '#64748b';

    // Sales Analytics (Line)
    new Chart(document.getElementById('salesAnalyticsChart'), {
        type: 'line',
        data: {
            labels: @json($charts['daily_collection']['labels']),
            datasets: [{
                label: 'Sales',
                data: @json($charts['daily_collection']['data']),
                borderColor: '#0ea5e9',
                backgroundColor: 'rgba(14,165,233,0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 3,
                pointBackgroundColor: '#0ea5e9',
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: tickColor } },
                x: { grid: { display: false }, ticks: { color: tickColor, maxRotation: 45 } }
            }
        }
    });

    // Customer Growth (Bar)
    new Chart(document.getElementById('customerGrowthChart'), {
        type: 'bar',
        data: {
            labels: @json($charts['customer_growth']['labels']),
            datasets: [{
                label: 'Customer',
                data: @json($charts['customer_growth']['data']),
                backgroundColor: '#0ea5e9',
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: tickColor } },
                x: { grid: { display: false }, ticks: { color: tickColor, maxRotation: 45 } }
            }
        }
    });

    // Package Distribution (Doughnut)
    new Chart(document.getElementById('packageDistributionChart'), {
        type: 'doughnut',
        data: {
            labels: @json($charts['package_distribution']['labels']),
            datasets: [{
                data: @json($charts['package_distribution']['data']),
                backgroundColor: ['#22c55e', '#0ea5e9', '#f43f5e', '#a855f7', '#f97316', '#06b6d4'],
                borderWidth: 0,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { padding: 12, usePointStyle: true, color: tickColor, font: { size: 11 } } }
            },
            cutout: '65%',
        }
    });

    // Monthly Revenue (Bar)
    new Chart(document.getElementById('monthlyRevenueChart'), {
        type: 'bar',
        data: {
            labels: @json($charts['monthly_revenue']['labels']),
            datasets: [{
                label: 'Revenue',
                data: @json($charts['monthly_revenue']['data']),
                backgroundColor: '#0ea5e9',
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: tickColor } },
                x: { grid: { display: false }, ticks: { color: tickColor } }
            }
        }
    });

    // Sales & User Growth (Dual Line)
    new Chart(document.getElementById('salesUserGrowthChart'), {
        type: 'line',
        data: {
            labels: @json($salesUserGrowth['labels']),
            datasets: [{
                label: 'Sales',
                data: @json($salesUserGrowth['sales']),
                borderColor: '#22c55e',
                backgroundColor: 'rgba(34,197,94,0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 2,
            }, {
                label: 'User',
                data: @json($salesUserGrowth['users']),
                borderColor: '#f43f5e',
                backgroundColor: 'rgba(244,63,94,0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 2,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top', align: 'end', labels: { color: tickColor, usePointStyle: true, boxWidth: 8 } }
            },
            scales: {
                y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: tickColor } },
                x: { grid: { display: false }, ticks: { color: tickColor, maxRotation: 45 } }
            }
        }
    });
</script>
@endpush
@endsection
