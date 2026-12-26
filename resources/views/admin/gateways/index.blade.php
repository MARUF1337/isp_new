@extends('layouts.app')
@section('title', 'Payment Gateways')

@section('content')
@include('admin.partials._page-header', ['title' => 'Payment Gateways', 'subtitle' => 'Configure mobile banking & online payment integrations. All gateways are disabled by default.'])

<div class="space-y-4">
    <section class="border rounded-xl p-5 space-y-3">
        <h2 class="font-bold">Merchant payment verification</h2>
        <p>Check the transaction ID, payer and amount in your merchant statement before approval. Approval renews the account immediately.</p>
        @forelse($orders as $order)
            <form method="post" action="{{ route('admin.gateways.review', $order->id) }}" class="border-t py-3">
                @csrf
                {{ $order->account }} · {{ $order->full_name }} · {{ $order->method }} · {{ $order->reference }} · ৳{{ number_format($order->bill / 100, 2) }}
                <button name="decision" value="approve" class="text-green-600 mx-3" onclick="return confirm('Verified this payment in the merchant statement?')">Approve and renew</button>
                <button name="decision" value="reject" class="text-red-600">Reject</button>
            </form>
        @empty
            <p>No payments awaiting approval.</p>
        @endforelse
        {{ $orders->links() }}
    </section>
    @foreach($gateways as $gateway)
        <form method="POST" action="{{ route('admin.gateways.update', $gateway) }}" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            @csrf
            @method('PUT')
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 rounded-lg {{ $gateway->is_enabled ? 'bg-sky-100 dark:bg-sky-900/40' : 'bg-gray-100 dark:bg-gray-700' }} flex items-center justify-center">
                        <span class="font-bold text-sky-600 dark:text-sky-400">{{ strtoupper(mb_substr($gateway->name, 0, 1)) }}</span>
                    </div>
                    <div>
                        <h2 class="font-semibold text-gray-900 dark:text-white">{{ $gateway->display_name }}</h2>
                        <p class="text-xs text-gray-500">{{ $gateway->name }} · Sandbox: {{ $gateway->is_sandbox ? 'Yes' : 'No' }}</p>
                    </div>
                </div>
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="hidden" name="is_enabled" value="0">
                    <input type="checkbox" name="is_enabled" value="1" @checked($gateway->is_enabled) class="rounded border-gray-300 text-sky-600">
                    Enabled
                </label>
            </div>

            <div class="grid md:grid-cols-4 gap-4 mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Display Name</label>
                    <input type="text" name="display_name" value="{{ $gateway->display_name }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Sort Order</label>
                    <input type="number" name="sort_order" value="{{ $gateway->sort_order }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                </div>
                <div class="flex items-end">
                    <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                        <input type="hidden" name="is_sandbox" value="0">
                        <input type="checkbox" name="is_sandbox" value="1" @checked($gateway->is_sandbox) class="rounded border-gray-300 text-sky-600"> Sandbox
                    </label>
                </div>
            </div>

            <div class="mt-4">
                <label>Public merchant number or payment instructions
                    <input name="instructions" value="{{ $gateway->config['instructions'] ?? '' }}" maxlength="500" class="w-full rounded-lg dark:bg-gray-900 text-sm">
                </label>
                <p class="text-sm my-2">Enable and turn off Sandbox to show these instructions for manual verification. Live SSLCommerz credentials enable automatic checkout instead.</p>
                <label class="block text-xs font-medium text-gray-500 mb-2">Credentials</label>
                @foreach($gateway->credential_fields ?? [] as $field)
                    <div class="mt-2">
                        <label class="block text-xs font-medium text-gray-500 mb-0.5">{{ ucfirst($field) }}</label>
                        <input type="password" name="credentials[{{ $field }}]" placeholder="••••••" autocomplete="off" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    </div>
                @endforeach
            </div>

            <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700 flex justify-end">
                <button type="submit" class="px-4 py-2 text-sm font-medium rounded-lg bg-sky-600 text-white hover:bg-sky-700">Update</button>
            </div>
        </form>
    @endforeach
</div>
@endsection
