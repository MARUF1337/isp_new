<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>@media print { .no-print { display: none; } }</style>
</head>
<body class="bg-gray-100 p-6">
    <div class="max-w-2xl mx-auto bg-white rounded-xl shadow p-8">
        <div class="flex items-center justify-between border-b-2 border-sky-600 pb-4 mb-6">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-lg bg-sky-600 flex items-center justify-center"><span class="text-white font-bold text-xl">M</span></div>
                <div>
                    <h1 class="text-xl font-bold text-gray-900">MINJU ISP</h1>
                    <p class="text-xs text-gray-500">{{ \App\Models\Setting::get('company.address') }} · {{ \App\Models\Setting::get('company.phone') }}</p>
                </div>
            </div>
            <div class="text-right">
                <p class="text-lg font-bold text-sky-700">INVOICE</p>
                <p class="text-sm font-medium">{{ $invoice->invoice_number }}</p>
                <p class="text-xs text-gray-500">{{ $invoice->created_at->format('d M Y') }}</p>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-6 mb-6 text-sm">
            <div>
                <p class="text-xs uppercase text-gray-400 mb-1">Billed To</p>
                <p class="font-bold text-gray-900">{{ $invoice->customer->full_name }}</p>
                <p class="text-gray-600">{{ $invoice->customer->customer_id }} · {{ $invoice->customer->phone_primary }}</p>
                <p class="text-gray-500 text-xs">{{ $invoice->customer->address }}</p>
            </div>
            <div class="text-right">
                <p class="text-xs uppercase text-gray-400 mb-1">Billing Period</p>
                <p class="text-gray-700">{{ $invoice->billing_period_start?->format('d M Y') }} — {{ $invoice->billing_period_end?->format('d M Y') }}</p>
                <p class="text-xs uppercase text-gray-400 mt-2 mb-1">Due Date</p>
                <p class="text-gray-700">{{ $invoice->due_date?->format('d M Y') }}</p>
            </div>
        </div>

        <table class="w-full text-sm mb-6">
            <thead class="bg-gray-50 text-gray-500 text-xs uppercase">
                <tr><th class="text-left px-4 py-2.5">Description</th><th class="text-right px-4 py-2.5">Amount</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <tr><td class="px-4 py-2.5">@if($invoice->notes === 'Advance recharge') Advance recharge @else {{ $invoice->package->name }} — {{ $invoice->package ? number_format($invoice->package->download_speed / 1000, 0) . '/' . number_format($invoice->package->upload_speed / 1000, 0) . ' Mbps' : '' }} @endif</td><td class="px-4 py-2.5 text-right">৳{{ number_format($invoice->monthly_price, 2) }}</td></tr>
                @if($invoice->discount_amount > 0)<tr><td class="px-4 py-2.5">Discount</td><td class="px-4 py-2.5 text-right text-emerald-600">− ৳{{ number_format($invoice->discount_amount, 2) }}</td></tr>@endif
                @if($invoice->vat_amount > 0)<tr><td class="px-4 py-2.5">VAT</td><td class="px-4 py-2.5 text-right">৳{{ number_format($invoice->vat_amount, 2) }}</td></tr>@endif
                @if($invoice->installation_charge > 0)<tr><td class="px-4 py-2.5">Installation</td><td class="px-4 py-2.5 text-right">৳{{ number_format($invoice->installation_charge, 2) }}</td></tr>@endif
                @if($invoice->previous_due > 0)<tr><td class="px-4 py-2.5">Previous Due</td><td class="px-4 py-2.5 text-right">৳{{ number_format($invoice->previous_due, 2) }}</td></tr>@endif
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-gray-200 font-bold"><td class="px-4 py-3">Total</td><td class="px-4 py-3 text-right">৳{{ number_format($invoice->total_amount, 2) }}</td></tr>
                <tr class="text-emerald-600"><td class="px-4 py-2">Paid</td><td class="px-4 py-2 text-right">৳{{ number_format($invoice->paid_amount, 2) }}</td></tr>
                <tr class="{{ $invoice->due_amount > 0 ? 'text-rose-600 font-bold' : 'text-gray-400' }}"><td class="px-4 py-2">Due</td><td class="px-4 py-2 text-right">৳{{ number_format($invoice->due_amount, 2) }}</td></tr>
            </tfoot>
        </table>

        <p class="text-xs text-gray-400 border-t border-gray-100 pt-4">This is a computer-generated invoice from MINJU ISP BILLING. Please keep for your records.</p>
    </div>

    <div class="max-w-2xl mx-auto mt-4 no-print text-center">
        <button onclick="window.print()" class="px-6 py-2.5 bg-sky-600 text-white rounded-lg text-sm font-medium hover:bg-sky-700">Print</button>
    </div>
</body>
</html>
