@extends('layouts.app')
@section('title', $customer->full_name)

@section('content')
@include('admin.customers._information')
@include('admin.customers._location')
<details id="client-history" @if(request()->hasAny(['invoice_page','entries','invoice_search'])) open @endif class="mt-4">
    <summary class="cursor-pointer py-2">Invoices, payments, sessions & transactions</summary>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="border-b border-gray-200 dark:border-gray-700 px-4 pt-3">
                <div class="flex gap-4 overflow-x-auto">
                    @php $sections = ['invoices' => 'Invoices', 'wallet'=>'Recharge History', 'macs'=>'MAC History', 'payments' => 'Payments', 'sessions' => 'Sessions', 'transactions' => 'Transactions']; @endphp
                    @foreach($sections as $key => $label)
                        <button id="history-{{ $key }}" onclick="showTab('{{ $key }}', this)" class="pb-3 text-sm font-medium border-b-2 {{ $loop->first ? 'border-sky-600 text-sky-600' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }} whitespace-nowrap">{{ $label }}</button>
                    @endforeach
                </div>
            </div>

            @foreach(['wallet'=>$wallet, 'macs'=>$macHistory] as $key=>$items)
                <div id="tab-{{ $key }}" class="tabpane hidden overflow-x-auto p-4">
                    <table class="w-full text-sm text-left">
                        <thead><tr>
                        @foreach($key==='wallet' ? ['Date','Action','Method','Amount','Balance','Remarks'] : ['First seen','MAC','Vendor','IP','Disconnected'] as $heading)
                            <th>{{ $heading }}</th>
                        @endforeach
                        </tr></thead>
                        <tbody>
                        @forelse($items as $entry)
                            <tr class="border-t">
                            @if($key==='wallet')
                                <td class="py-3">{{ $entry->created_at }}</td><td>{{ ucfirst($entry->type) }} · {{ $entry->category }}</td>
                                <td>{{ $entry->payment?->payment_method ?? $entry->description }}</td><td>{{ $entry->amount }}</td>
                                <td>{{ $entry->balance_after }}</td><td>{{ $entry->notes ?: $entry->payment?->notes }}</td>
                            @else
                                <td class="py-3">{{ $entry->connected_at }}</td><td>{{ $entry->mac_address }}</td>
                                <td>{{ \App\Models\CustomerSession::vendor($entry->mac_address) }}</td><td>{{ $entry->ip_address }}</td>
                                <td>{{ $entry->disconnected_at ?? 'Active' }}</td>
                            @endif
                            </tr>
                        @empty
                            <tr><td colspan="5">No history yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                    {{ $items->links() }}
                </div>
            @endforeach
            <div id="tab-invoices" class="tabpane">
                @include('admin.customers._invoices')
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
                            <th class="text-left px-4 py-2.5 font-medium">IP</th><th class="text-left px-4 py-2.5 font-medium">MAC</th><th class="text-left px-4 py-2.5 font-medium">Uptime</th><th class="text-left px-4 py-2.5 font-medium">In / Out</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($sessions as $session)
                                <tr>
                                    <td class="px-4 py-2.5 text-xs">{{ $session->connected_at?->format('d M H:i') }}</td>
                                    <td class="px-4 py-2.5 text-xs">{{ $session->disconnected_at?->format('d M H:i') ?? '—' }}</td>
                                    <td class="px-4 py-2.5 font-mono text-xs">{{ $session->ip_address ?? '—' }}</td>
                                    <td class="px-4 py-2.5 font-mono text-xs">{{ $session->mac_address ?? '—' }}</td>
                                    <td class="px-4 py-2.5 text-xs">{{ $session->formatted_uptime ?? '—' }}</td>
                                    <td class="px-4 py-2.5 text-xs">{{ $session->traffic_display }}</td>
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
</details>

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
                        @foreach(['cash', 'bkash', 'nagad', 'rocket', 'bank_transfer', 'other'] as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach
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
        <h3 class="font-semibold text-gray-900 dark:text-white mb-1">Recharge Balance</h3>
        <p class="text-sm mb-4">Client ID {{ $customer->customer_id }} · Balance {{ $customer->advance_balance }} BDT</p>
        <form method="POST" action="{{ route('admin.customers.recharge', $customer) }}" class="space-y-3">
            @csrf
            <fieldset class="flex gap-4" onchange="const renew=this.form.renew_now; renew.disabled=event.target.value==='debit'; if(renew.disabled) renew.checked=false">
                <label><input type="radio" name="action" value="credit" checked> Credit</label>
                <label><input type="radio" name="action" value="debit"> Debit</label>
            </fieldset>
            <div>
                <label>Amount (BDT)</label>
                <input type="number" name="amount" min="0.01" step="0.01" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Method</label>
                <select name="payment_method" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    @foreach(['cash', 'bkash', 'nagad', 'rocket', 'bank_transfer', 'other'] as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach
                </select>
            </div>
            <label class="block">Transaction Remarks *
                <textarea required maxlength="500" name="notes" class="w-full rounded-lg dark:bg-gray-900"></textarea>
            </label>
            <label class="block"><input type="checkbox" name="send_sms" value="1"> Send SMS</label>
            <label class="block"><input type="checkbox" name="renew_now" value="1"> Renew Now</label>
            <div class="flex gap-2 pt-2">
                <button type="submit" class="flex-1 rounded-lg bg-sky-600 text-white py-2">Confirm Recharge</button>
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
function openHistory(name) {
    const history = document.getElementById('client-history');
    history.open = true;
    document.getElementById('history-' + name).click();
    history.scrollIntoView({behavior:'smooth'});
}
function showTab(name, btn) {
    document.querySelectorAll('.tabpane').forEach(p => p.classList.add('hidden'));
    document.getElementById('tab-' + name).classList.remove('hidden');
    document.querySelectorAll('[onclick^="showTab"]').forEach(b => { b.classList.remove('border-sky-600', 'text-sky-600'); b.classList.add('border-transparent', 'text-gray-500'); });
    btn.classList.add('border-sky-600', 'text-sky-600'); btn.classList.remove('border-transparent', 'text-gray-500');
}
@if(request()->has('mac_page'))
openHistory('macs');
@elseif(request()->has('wallet_page'))
openHistory('wallet');
@endif
document.addEventListener('keydown', e => { if (e.key === 'Escape') document.querySelectorAll('.modal').forEach(m => m.classList.add('hidden')); });
</script>
@endpush
