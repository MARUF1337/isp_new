<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: 'Courier New', monospace; width: 80mm; margin: 0 auto; padding: 8px; font-size: 12px; color: #000; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        hr { border: none; border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; }
        .right { text-align: right; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="center bold">MINJU ISP</div>
    <div class="center">{{ \App\Models\Setting::get('company.phone') }}</div>
    <hr>
    <div>MONEY RECEIPT</div>
    <div>{{ $invoice->invoice_number }}</div>
    <div>{{ $invoice->created_at->format('d/m/Y h:i A') }}</div>
    <hr>
    <div>Customer: {{ $invoice->customer->full_name }}</div>
    <div>ID: {{ $invoice->customer->customer_id }}</div>
    <div>Phone: {{ $invoice->customer->phone_primary }}</div>
    <hr>
    <table>
        <tr><td>@if($invoice->notes === 'Advance recharge') Advance recharge @else {{ $invoice->package->name }} ({{ $invoice->billing_period_start?->format('d/m') }}-{{ $invoice->billing_period_end?->format('d/m') }}) @endif</td><td class="right">৳{{ number_format($invoice->monthly_price, 2) }}</td></tr>
        @if($invoice->discount_amount > 0)<tr><td>Discount</td><td class="right">-৳{{ number_format($invoice->discount_amount, 2) }}</td></tr>@endif
        @if($invoice->vat_amount > 0)<tr><td>VAT</td><td class="right">৳{{ number_format($invoice->vat_amount, 2) }}</td></tr>@endif
        @if($invoice->installation_charge > 0)<tr><td>Installation</td><td class="right">৳{{ number_format($invoice->installation_charge, 2) }}</td></tr>@endif
        @if($invoice->previous_due > 0)<tr><td>Previous Due</td><td class="right">৳{{ number_format($invoice->previous_due, 2) }}</td></tr>@endif
    </table>
    <hr>
    <table class="bold">
        <tr><td>TOTAL</td><td class="right">৳{{ number_format($invoice->total_amount, 2) }}</td></tr>
        <tr><td>PAID</td><td class="right">৳{{ number_format($invoice->paid_amount, 2) }}</td></tr>
        <tr><td>DUE</td><td class="right">৳{{ number_format($invoice->due_amount, 2) }}</td></tr>
    </table>
    <hr>
    <div class="center">Thank you for your payment!</div>
    <div class="center">— MINJU ISP BILLING —</div>
    <div class="no-print center" style="margin-top:12px">
        <button onclick="window.print()">Print</button>
    </div>
</body>
</html>
