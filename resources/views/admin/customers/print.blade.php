<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $customer->full_name }} — {{ $customer->customer_id }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600&display=swap" rel="stylesheet">
    <style>
        @media print { .no-print { display: none; } body { -webkit-print-color-adjust: exact; } }
        body { font-family: 'Hind Siliguri', sans-serif; }
    </style>
</head>
<body class="bg-gray-100 p-6">
    <div class="max-w-2xl mx-auto bg-white rounded-xl shadow p-8">
        <div class="flex items-center justify-between border-b-2 border-sky-600 pb-4 mb-6">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-lg bg-sky-600 flex items-center justify-center">
                    <span class="text-white font-bold text-xl">M</span>
                </div>
                <div>
                    <h1 class="text-xl font-bold text-gray-900">MINJU ISP</h1>
                    <p class="text-xs text-gray-500">Internet Service Provider</p>
                </div>
            </div>
            <div class="text-right text-xs text-gray-500">
                <p>Printed: {{ now()->format('d M Y h:i A') }}</p>
                <p>{{ \App\Models\Setting::get('company.phone') }}</p>
            </div>
        </div>

        <div class="flex items-center justify-between mb-6">
            <h2 class="text-lg font-bold text-gray-900">Customer Information</h2>
            <span class="px-3 py-1 rounded-full text-xs font-medium {{ in_array($customer->status, ['active', 'online']) ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600' }}">{{ ucfirst(str_replace('_', ' ', $customer->status)) }}</span>
        </div>

        <div class="grid grid-cols-2 gap-x-8 gap-y-3 text-sm">
            <div class="flex justify-between border-b border-gray-100 pb-2"><span class="text-gray-500">Customer ID</span><span class="font-semibold">{{ $customer->customer_id }}</span></div>
            <div class="flex justify-between border-b border-gray-100 pb-2"><span class="text-gray-500">Full Name</span><span class="font-semibold">{{ $customer->full_name }}</span></div>
            @if($customer->full_name_bn)
                <div class="flex justify-between border-b border-gray-100 pb-2"><span class="text-gray-500">নাম (বাংলা)</span><span class="font-semibold">{{ $customer->full_name_bn }}</span></div>
            @endif
            <div class="flex justify-between border-b border-gray-100 pb-2"><span class="text-gray-500">PPPoE Username</span><span class="font-mono">{{ $customer->pppoe_username }}</span></div>
            <div class="flex justify-between border-b border-gray-100 pb-2"><span class="text-gray-500">Phone</span><span>{{ $customer->phone_primary }}</span></div>
            @if($customer->phone_secondary)
                <div class="flex justify-between border-b border-gray-100 pb-2"><span class="text-gray-500">Alt. Phone</span><span>{{ $customer->phone_secondary }}</span></div>
            @endif
            <div class="flex justify-between border-b border-gray-100 pb-2"><span class="text-gray-500">Package</span><span>{{ $customer->package->name ?? '—' }}</span></div>
            <div class="flex justify-between border-b border-gray-100 pb-2"><span class="text-gray-500">Speed</span><span>{{ $customer->package ? number_format($customer->package->download_speed / 1000, 0) . '/' . number_format($customer->package->upload_speed / 1000, 0) . ' Mbps' : '—' }}</span></div>
            <div class="flex justify-between border-b border-gray-100 pb-2"><span class="text-gray-500">Router</span><span>{{ $customer->router->name ?? '—' }}</span></div>
            <div class="flex justify-between border-b border-gray-100 pb-2"><span class="text-gray-500">Zone</span><span>{{ $customer->zone->name ?? '—' }}</span></div>
            <div class="flex justify-between border-b border-gray-100 pb-2"><span class="text-gray-500">Monthly Bill</span><span class="font-semibold">৳{{ number_format($customer->monthly_bill, 2) }}</span></div>
            <div class="flex justify-between border-b border-gray-100 pb-2"><span class="text-gray-500">Previous Due</span><span class="{{ $customer->previous_due > 0 ? 'text-rose-600 font-semibold' : '' }}">৳{{ number_format($customer->previous_due, 2) }}</span></div>
            <div class="flex justify-between border-b border-gray-100 pb-2"><span class="text-gray-500">Registration</span><span>{{ $customer->registration_date?->format('d M Y') }}</span></div>
            <div class="flex justify-between border-b border-gray-100 pb-2"><span class="text-gray-500">Expiration</span><span class="font-semibold">{{ $customer->expiration_date?->format('d M Y') }}</span></div>
            <div class="flex justify-between border-b border-gray-100 pb-2 col-span-2"><span class="text-gray-500">Address</span><span>{{ $customer->address ?? '—' }}</span></div>
        </div>

        <div class="mt-8 pt-4 border-t border-gray-200 text-xs text-gray-400 flex justify-between">
            <span>Generated by MINJU ISP BILLING</span>
            <span>{{ $customer->customer_id }}</span>
        </div>
    </div>

    <div class="max-w-2xl mx-auto mt-4 no-print text-center">
        <button onclick="window.print()" class="px-6 py-2.5 bg-sky-600 text-white rounded-lg text-sm font-medium hover:bg-sky-700">Print</button>
        <button onclick="window.close()" class="ml-2 px-6 py-2.5 bg-gray-200 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-300">Close</button>
    </div>
</body>
</html>
