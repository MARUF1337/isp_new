<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customer Portal</title>
    <style>
        body{font:16px/1.5 system-ui;color:#193449;background:#eef5f7;margin:0;padding:6vh 16px}
        main{max-width:430px;margin:auto;background:white;padding:28px;border-radius:18px;box-shadow:0 10px 32px #19344910}
        h1{margin:0;font-size:24px}h2{font-size:19px}button,input{font:inherit;padding:12px;width:100%;box-sizing:border-box;border:1px solid #bfd2dc;border-radius:8px}
        label{display:block;margin:16px 0}button{background:#086956;color:white;cursor:pointer;font-weight:600}button:disabled{opacity:.5}
        dl{display:grid;grid-template-columns:1fr auto;gap:12px}dd{margin:0;font-weight:600;text-align:right}small{color:#516575}
        .exit{background:white;color:#193449;margin-top:14px}.error{color:#a52323}.success{color:#086956}
    </style>
</head>
<body><main>
    <h1>Customer Portal</h1>
    @if($errors->any()) <p class="error">{{ $errors->first() }}</p> @endif
    @if(session('success')) <p class="success">{{ session('success') }}</p> @endif
    @if(!$customer)
        <form method="post" action="{{ route('portal.login') }}">
            @csrf
            <label>Customer ID<input name="customer_id" autocomplete="username" required></label>
            <label>Portal password<input type="password" name="password" autocomplete="current-password" required></label>
            <button>Sign in</button>
        </form>
    @else
        <p>{{ $customer->full_name }} · {{ $customer->customer_id }}</p>
        <h2>Full Month · {{ $customer->package?->name }}</h2>
        <dl>
            <dt>Current expiry</dt><dd>{{ $quote['status'] === 'pending' ? 'Pending' : $customer->formattedExpiry('d M Y') }}</dd>
            <dt>Next expiry</dt><dd>{{ $quote['next'] }}</dd>
            <dt>Wallet balance</dt><dd>৳{{ number_format($quote['balance']/100, 2) }}</dd>
            <dt>Monthly bill</dt><dd>৳{{ number_format($quote['bill']/100, 2) }}</dd>
        </dl>
        <p><small>Your connection will expire at the time of payment on the next expiry date.</small></p>
        @if(!$customer->package || $quote['bill'] <= 0 || !in_array($customer->status, \App\Services\Billing\FullMonth::PORTAL_STATUSES, true))
            <p>Contact support to renew this account.</p>
        @elseif($quote['balance'] < $quote['bill'])
            <p class="error">Insufficient advance balance. Contact support to top up.</p>
        @else
            <form method="post" action="{{ route('portal.renew') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <button>Pay ৳{{ number_format($quote['bill']/100, 2) }} from wallet</button>
            </form>
        @endif
        @if($customer->package && $quote['bill'] > 0 && in_array($customer->status, \App\Services\Billing\FullMonth::PORTAL_STATUSES, true))
            @foreach($gateways as $gateway)
                <details style="margin-top:16px">
                    <summary>{{ $gateway->display_name }} · Merchant payment</summary>
                    <form method="post" action="{{ route('portal.merchant') }}">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">
                        <input type="hidden" name="gateway" value="{{ $gateway->id }}">
                        @if(\App\Services\Billing\MerchantRenewal::hosted($gateway))
                            <p>Choose bKash, Nagad, Rocket or another available method at checkout.</p>
                            <label>Email<input name="email" type="email" value="{{ $customer->email }}" required></label>
                            <button>Continue to secure checkout</button>
                        @else
                            <p>{{ $gateway->config['instructions'] }}</p>
                            <small>Pay the monthly bill first. Renewal starts when staff verify the payment.</small>
                            <label>Transaction ID<input name="reference" required maxlength="100"></label>
                            <button>Submit for verification</button>
                        @endif
                    </form>
                </details>
            @endforeach
        @endif
        @foreach($orders as $order)
            <p><small>{{ strtoupper($order->method) }} · ৳{{ number_format($order->bill / 100, 2) }} · {{ $order->status }}</small></p>
        @endforeach
        <form method="post" action="{{ route('portal.logout') }}">@csrf<button class="exit">Sign out</button></form>
    @endif
</main></body>
</html>
