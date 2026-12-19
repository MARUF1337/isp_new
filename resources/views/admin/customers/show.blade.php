@extends('layouts.app')
@section('title', $customer->full_name)

@section('content')
<div class="flex flex-col lg:flex-row lg:items-start gap-6">
    {{-- Left column --}}
    <div class="lg:w-2/3 space-y-6">
        {{-- Header card --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-full bg-sky-100 dark:bg-sky-900/40 flex items-center justify-center">
                        <span class="text-xl font-bold text-sky-700 dark:text-sky-300">{{ mb_substr($customer->full_name, 0, 1) }}</span>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ $customer->full_name }}</h1>
                        <p class="text-sm text-gray-500">{{ $customer->customer_id }} · <span class="font-mono">{{ $customer->pppoe_username }}</span></p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @php
                        $statusStyles = [
                            'active' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400',
                            'online' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400',
                            'offline' => 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400',
                            'expired' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400',
                            'suspended' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400',
                            'disabled' => 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400',
                            'left' => 'bg-gray-100 text-gray-400 dark:bg-gray-700 dark:text-gray-500',
                            'pending_activation' => 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-400',
                        ];
                    @endphp
                    <span class="px-2.5 py-1 rounded-full text-xs font-medium {{ $statusStyles[$customer->status] ?? '' }}">{{ ucfirst(str_replace('_', ' ', $customer->status)) }}</span>
                    <span class="text-xs text-gray-500">Expires {{ $customer->expiration_date?->format('d M Y') }} ({{ $customer->days_remaining }}d left)</span>
                </div>
            </div>

            {{-- Quick actions --}}
            <div class="mt-5 flex flex-wrap gap-2 pt-4 border-t border-gray-200 dark:border-gray-700">
                @if($customer->status === 'pending_activation')
                    <form method="POST" action="{{ route('admin.customers.activate', $customer) }}">@csrf
                        <button class="px-3.5 py-2 text-sm font-medium rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 inline-flex items-center gap-1.5"><i data-lucide="play" class="w-4 h-4"></i>Activate</button>
                    </form>
                @endif
                @if(in_array($customer->status, ['active', 'online', 'offline', 'expired']))
                    <form method="POST" action="{{ route('admin.customers.suspend', $customer) }}">@csrf
                        <button class="px-3.5 py-2 text-sm font-medium rounded-lg border border-amber-300 text-amber-700 dark:border-amber-700 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-500/10 inline-flex items-center gap-1.5"><i data-lucide="pause" class="w-4 h-4"></i>Suspend</button>
                    </form>
                @endif
                @if($customer->status === 'suspended')
                    <form method="POST" action="{{ route('admin.customers.unsuspend', $customer) }}">@csrf
                        <button class="px-3.5 py-2 text-sm font-medium rounded-lg border border-emerald-300 text-emerald-700 dark:border-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 inline-flex items-center gap-1.5"><i data-lucide="play" class="w-4 h-4"></i>Unsuspend</button>
                    </form>
                @endif
                @if(!in_array($customer->status, ['disabled', 'left']))
                    <form method="POST" action="{{ route('admin.customers.disable', $customer) }}" onsubmit="return confirm('Disable customer and disconnect from router?')">@csrf
                        <button class="px-3.5 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 inline-flex items-center gap-1.5"><i data-lucide="ban" class="w-4 h-4"></i>Disable</button>
                    </form>
                @endif
                <button type="button" onclick="openModal('renewModal')" class="px-3.5 py-2 text-sm font-medium rounded-lg bg-sky-600 text-white hover:bg-sky-700 inline-flex items-center gap-1.5"><i data-lucide="refresh-cw" class="w-4 h-4"></i>Renew</button>
                <button type="button" onclick="openModal('rechargeModal')" class="px-3.5 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 inline-flex items-center gap-1.5"><i data-lucide="wallet" class="w-4 h-4"></i>Recharge</button>
                <button type="button" onclick="openModal('packageModal')" class="px-3.5 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 inline-flex items-center gap-1.5"><i data-lucide="repeat" class="w-4 h-4"></i>Change Package</button>
                <button type="button" onclick="openModal('passwordModal')" class="px-3.5 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 inline-flex items-center gap-1.5"><i data-lucide="key-round" class="w-4 h-4"></i>Password</button>
                <form method="POST" action="{{ route('admin.customers.disconnect', $customer) }}">@csrf
                    <button class="px-3.5 py-2 text-sm font-medium rounded-lg border border-rose-300 text-rose-700 dark:border-rose-700 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 inline-flex items-center gap-1.5"><i data-lucide="unlink" class="w-4 h-4"></i>Disconnect</button>
                </form>
                <a href="{{ route('admin.customers.print', $customer) }}" target="_blank" class="px-3.5 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 inline-flex items-center gap-1.5"><i data-lucide="printer" class="w-4 h-4"></i>Print</a>
                @if(!in_array($customer->status, ['left']))
                    <form method="POST" action="{{ route('admin.customers.mark-left', $customer) }}" onsubmit="return confirm('Mark as LEFT? Financial records are preserved.')">@csrf
                        <button class="px-3.5 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 inline-flex items-center gap-1.5"><i data-lucide="user-minus" class="w-4 h-4"></i>Mark Left</button>
                    </form>
                @endif
                <a href="{{ route('admin.customers.edit', $customer) }}" class="px-3.5 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 inline-flex items-center gap-1.5"><i data-lucide="pencil" class="w-4 h-4"></i>Edit</a>
            </div>
        </div>

        {{-- Tabs --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="border-b border-gray-200 dark:border-gray-700 px-4 pt-3">
                <div class="flex gap-4 overflow-x-auto">
                    @php $sections = ['invoices' => 'Invoices', 'payments' => 'Payments', 'sessions' => 'Sessions', 'transactions' => 'Transactions']; @endphp
                    @foreach($sections as $key => $label)
                        <button onclick="showTab('{{ $key }}', this)" class="pb-3 text-sm font-medium border-b-2 {{ $loop->first ? 'border-sky-600 text-sky-600' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }} whitespace-nowrap">{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            <div id="tab-invoices" class="tabpane">
                @if($invoices->isEmpty())
                    @include('admin.partials._empty', ['message' => 'No invoices yet'])
                @else
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                            <th class="text-left px-4 py-2.5 font-medium">Invoice</th><th class="text-left px-4 py-2.5 font-medium">Period</th>
                            <th class="text-left px-4 py-2.5 font-medium">Total</th><th class="text-left px-4 py-2.5 font-medium">Due</th><th class="text-left px-4 py-2.5 font-medium">Status</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($invoices as $invoice)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                    <td class="px-4 py-2.5"><a href="{{ route('admin.invoices.show', $invoice) }}" class="text-sky-600 hover:underline">{{ $invoice->invoice_number }}</a></td>
                                    <td class="px-4 py-2.5 text-xs">{{ $invoice->billing_period_start?->format('d M') }} – {{ $invoice->billing_period_end?->format('d M Y') }}</td>
                                    <td class="px-4 py-2.5">৳{{ number_format($invoice->total_amount, 2) }}</td>
                                    <td class="px-4 py-2.5">{{ $invoice->due_amount > 0 ? '৳' . number_format($invoice->due_amount, 2) : '—' }}</td>
                                    <td class="px-4 py-2.5"><span class="px-2 py-0.5 rounded text-xs">{{ $invoice->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            <div id="tab-payments" class="tabpane hidden">
                @if($payments->isEmpty())
                    @include('admin.partials._empty', ['message' => 'No payments yet'])
                @else
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                            <th class="text-left px-4 py-2.5 font-medium">Payment</th><th class="text-left px-4 py-2.5 font-medium">Date</th>
                            <th class="text-left px-4 py-2.5 font-medium">Method</th><th class="text-left px-4 py-2.5 font-medium">Amount</th><th class="text-left px-4 py-2.5 font-medium">Status</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($payments as $payment)
                                <tr>
                                    <td class="px-4 py-2.5">{{ $payment->payment_number }}</td>
                                    <td class="px-4 py-2.5 text-xs">{{ $payment->payment_date?->format('d M Y') }}</td>
                                    <td class="px-4 py-2.5 text-xs uppercase">{{ $payment->payment_method }}</td>
                                    <td class="px-4 py-2.5 font-medium">৳{{ number_format($payment->amount, 2) }}</td>
                                    <td class="px-4 py-2.5"><span class="px-2 py-0.5 rounded text-xs {{ $payment->status === 'completed' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-gray-100 text-gray-500' }}">{{ $payment->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            <div id="tab-sessions" class="tabpane hidden">
                @if($sessions->isEmpty())
                    @include('admin.partials._empty', ['message' => 'No session history'])
                @else
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                            <th class="text-left px-4 py-2.5 font-medium">Started</th><th class="text-left px-4 py-2.5 font-medium">Ended</th>
                            <th class="text-left px-4 py-2.5 font-medium">IP</th><th class="text-left px-4 py-2.5 font-medium">MAC</th><th class="text-left px-4 py-2.5 font-medium">Uptime</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($sessions as $session)
                                <tr>
                                    <td class="px-4 py-2.5 text-xs">{{ $session->started_at ?? $session->created_at?->format('d M H:i') }}</td>
                                    <td class="px-4 py-2.5 text-xs">{{ $session->ended_at?->format('d M H:i') ?? '—' }}</td>
                                    <td class="px-4 py-2.5 font-mono text-xs">{{ $session->ip_address ?? '—' }}</td>
                                    <td class="px-4 py-2.5 font-mono text-xs">{{ $session->mac_address ?? '—' }}</td>
                                    <td class="px-4 py-2.5 text-xs">{{ $session->uptime ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            <div id="tab-transactions" class="tabpane hidden">
                @if($transactions->isEmpty())
                    @include('admin.partials._empty', ['message' => 'No transactions'])
                @else
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                            <th class="text-left px-4 py-2.5 font-medium">TXN</th><th class="text-left px-4 py-2.5 font-medium">Type</th>
                            <th class="text-left px-4 py-2.5 font-medium">Category</th><th class="text-left px-4 py-2.5 font-medium">Amount</th><th class="text-left px-4 py-2.5 font-medium">Description</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($transactions as $tx)
                                <tr>
                                    <td class="px-4 py-2.5 text-xs">{{ $tx->transaction_number }}</td>
                                    <td class="px-4 py-2.5"><span class="px-2 py-0.5 rounded text-xs font-medium {{ $tx->type === 'credit' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400' }}">{{ $tx->type }}</span></td>
                                    <td class="px-4 py-2.5 text-xs">{{ $tx->category }}</td>
                                    <td class="px-4 py-2.5 font-medium">৳{{ number_format($tx->amount, 2) }}</td>
                                    <td class="px-4 py-2.5 text-xs text-gray-500 max-w-48 truncate">{{ $tx->description }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>

    {{-- Right column --}}
    <div class="lg:w-1/3 space-y-6">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold text-gray-900 dark:text-white mb-3">Connection Info</h2>
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Router</dt><dd class="font-medium">{{ $customer->router->name ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Package</dt><dd class="font-medium">{{ $customer->package->name ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Profile</dt><dd class="font-mono text-xs">{{ $customer->package->routerProfile->name ?? 'orphaned' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Speed</dt><dd>{{ $customer->package ? number_format($customer->package->download_speed / 1000, 0) . 'M / ' . number_format($customer->package->upload_speed / 1000, 0) . 'M' : '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Type</dt><dd class="uppercase text-xs font-medium">{{ $customer->connection_type }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Provisioning</dt><dd><span class="px-2 py-0.5 rounded text-xs {{ $customer->provisioning_status === 'provisioned' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : ($customer->provisioning_status === 'failed' ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400' : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400') }}">{{ $customer->provisioning_status }}</span></dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">MAC</dt><dd class="font-mono text-xs">{{ $customer->mac_address ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Static IP</dt><dd class="font-mono text-xs">{{ $customer->static_ip ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">ONU</dt><dd class="font-mono text-xs">{{ $customer->onu_serial ?? '—' }}</dd></div>
            </dl>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold text-gray-900 dark:text-white mb-3">Financial Summary</h2>
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Monthly Bill</dt><dd class="font-medium">৳{{ number_format($customer->monthly_bill, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Previous Due</dt><dd class="{{ $customer->previous_due > 0 ? 'text-rose-600 font-semibold' : '' }}">৳{{ number_format($customer->previous_due, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Advance Balance</dt><dd class="text-emerald-600">৳{{ number_format($customer->advance_balance, 2) }}</dd></div>
                <div class="flex justify-between border-t border-gray-200 dark:border-gray-700 pt-2.5"><dt class="text-gray-500">Installation</dt><dd>৳{{ number_format($customer->installation_charge, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Zone</dt><dd>{{ $customer->zone->name ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Reseller</dt><dd>{{ $customer->reseller->name ?? 'Direct' }}</dd></div>
            </dl>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <h2 class="font-semibold text-gray-900 dark:text-white mb-3">Contact</h2>
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Primary</dt><dd><a href="tel:{{ $customer->phone_primary }}" class="text-sky-600 hover:underline">{{ $customer->phone_primary }}</a></dd></div>
                @if($customer->phone_secondary)<div class="flex justify-between"><dt class="text-gray-500">Secondary</dt><dd>{{ $customer->phone_secondary }}</dd></div>@endif
                @if($customer->email)<div class="flex justify-between"><dt class="text-gray-500">Email</dt><dd class="text-xs">{{ $customer->email }}</dd></div>@endif
                @if($customer->address)<div class="text-xs text-gray-500 pt-1">{{ $customer->address }}</div>@endif
            </dl>
        </div>
    </div>
</div>

{{-- Renew Modal --}}
<div id="renewModal" class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/50" onclick="closeModal('renewModal')"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 max-w-md w-full p-6">
        <h3 class="font-semibold text-gray-900 dark:text-white mb-4">Renew Customer</h3>
        <form method="POST" action="{{ route('admin.customers.renew', $customer) }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Amount (BDT)</label>
                <input type="number" name="amount" value="{{ $customer->monthly_bill }}" min="0" step="0.01" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Method</label>
                    <select name="payment_method" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                        @foreach(['cash', 'bkash', 'nagad', 'rocket', 'bank', 'online'] as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Discount</label>
                    <input type="number" name="discount" value="0" min="0" step="0.01" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Reference / Note</label>
                <input type="text" name="transaction_reference" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="flex gap-2 pt-2">
                <button type="submit" class="flex-1 px-4 py-2.5 bg-sky-600 text-white text-sm font-medium rounded-lg hover:bg-sky-700">Confirm Renewal</button>
                <button type="button" onclick="closeModal('renewModal')" class="px-4 py-2.5 text-sm text-gray-500 hover:text-gray-700">Cancel</button>
            </div>
        </form>
    </div>
</div>

{{-- Recharge Modal --}}
<div id="rechargeModal" class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/50" onclick="closeModal('rechargeModal')"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 max-w-md w-full p-6">
        <h3 class="font-semibold text-gray-900 dark:text-white mb-1">Recharge (Advance)</h3>
        <p class="text-xs text-gray-500 mb-4">Adds to advance balance — expiry unchanged.</p>
        <form method="POST" action="{{ route('admin.customers.recharge', $customer) }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Amount (BDT)</label>
                <input type="number" name="amount" min="1" step="0.01" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Method</label>
                <select name="payment_method" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    @foreach(['cash', 'bkash', 'nagad', 'rocket', 'bank', 'online'] as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach
                </select>
            </div>
            <div class="flex gap-2 pt-2">
                <button type="submit" class="flex-1 px-4 py-2.5 bg-sky-600 text-white text-sm font-medium rounded-lg hover:bg-sky-700">Confirm Recharge</button>
                <button type="button" onclick="closeModal('rechargeModal')" class="px-4 py-2.5 text-sm text-gray-500 hover:text-gray-700">Cancel</button>
            </div>
        </form>
    </div>
</div>

{{-- Change Package Modal --}}
<div id="packageModal" class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/50" onclick="closeModal('packageModal')"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 max-w-md w-full p-6">
        <h3 class="font-semibold text-gray-900 dark:text-white mb-4">Change Package</h3>
        <form method="POST" action="{{ route('admin.customers.change-package', $customer) }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">New Package</label>
                <select name="package_id" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    @foreach(\App\Models\Package::with('routerProfile')->where('is_active', true)->get() as $pkg)
                        <option value="{{ $pkg->id }}" @selected($pkg->id === $customer->package_id)>{{ $pkg->name }} (৳{{ number_format($pkg->monthly_price, 0) }}) @if(!$pkg->routerProfile)⚠ @endif</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">Packages without a valid profile mapping (⚠) will be rejected.</p>
            </div>
            <div class="flex gap-2 pt-2">
                <button type="submit" class="flex-1 px-4 py-2.5 bg-sky-600 text-white text-sm font-medium rounded-lg hover:bg-sky-700">Change & Reprovision</button>
                <button type="button" onclick="closeModal('packageModal')" class="px-4 py-2.5 text-sm text-gray-500 hover:text-gray-700">Cancel</button>
            </div>
        </form>
    </div>
</div>

{{-- Change Password Modal --}}
<div id="passwordModal" class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/50" onclick="closeModal('passwordModal')"></div>
    <div class="relative bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 max-w-md w-full p-6">
        <h3 class="font-semibold text-gray-900 dark:text-white mb-4">Change PPPoE Password</h3>
        <form method="POST" action="{{ route('admin.customers.change-password', $customer) }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">New Password</label>
                <input type="text" name="pppoe_password" required minlength="4" maxlength="64" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm font-mono">
            </div>
            <div class="flex gap-2 pt-2">
                <button type="submit" class="flex-1 px-4 py-2.5 bg-sky-600 text-white text-sm font-medium rounded-lg hover:bg-sky-700">Update on Router</button>
                <button type="button" onclick="closeModal('passwordModal')" class="px-4 py-2.5 text-sm text-gray-500 hover:text-gray-700">Cancel</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
function closeModal(id) { document.getElementById(id).classList.add('hidden'); }
function showTab(name, btn) {
    document.querySelectorAll('.tabpane').forEach(p => p.classList.add('hidden'));
    document.getElementById('tab-' + name).classList.remove('hidden');
    document.querySelectorAll('[onclick^="showTab"]').forEach(b => { b.classList.remove('border-sky-600', 'text-sky-600'); b.classList.add('border-transparent', 'text-gray-500'); });
    btn.classList.add('border-sky-600', 'text-sky-600'); btn.classList.remove('border-transparent', 'text-gray-500');
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') document.querySelectorAll('.modal').forEach(m => m.classList.add('hidden')); });
</script>
@endpush
