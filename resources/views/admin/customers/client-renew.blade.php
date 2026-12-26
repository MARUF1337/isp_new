@extends('layouts.app')
@section('title', $mode === 'online' ? 'Online Renew' : 'Client Renew Special')
@section('content')
<style>
.renew-card{max-width:790px;padding:clamp(12px,3vw,30px);border-radius:8px;box-shadow:0 8px 32px #0001}
.renew-card table{width:100%;font-size:14px;text-align:left;margin:18px 0}
.renew-card :is(td,th){border:1px solid #94a3b855;padding:9px;overflow-wrap:anywhere}
.renew-card th{background:#94a3b810;width:32%;font-weight:500}
.renew-card :is(input:not([type=checkbox]),select){width:100%;min-width:0;border:1px solid #94a3b888;border-radius:4px;padding:7px;background:transparent}
.renew-card option{color:#334155}
.renew-card button,.renew-card a{display:inline-block;border-radius:4px;padding:9px 22px;color:white;background:#128568;margin-top:16px}
.renew-card a{background:#64748b}
.renew-card article{border:1px solid #94a3b877;padding:16px;margin-top:12px;border-radius:6px}
</style>
@php
    $online = $mode === 'online';
    $bill = number_format($quote['bill']/100,2).' Tk';
    $back = $price === null ? route('admin.customers.show',$customer) : route('admin.operator');
    $base = \Carbon\CarbonImmutable::parse($start);
@endphp
<section class="renew-card bg-white dark:bg-gray-800" @if($online) style="max-width:510px;margin:auto" @endif>
<h1 class="text-xl font-semibold">@yield('title')</h1>
<form id="special" method="post" action="{{ route('admin.customers.renew-preview') }}">
@csrf
<table>
<tr><th>Client ID</th><td style="color:#e75486">{{ $customer->customer_id }}</td></tr>
<tr><th>User ID</th><td>{{ $customer->pppoe_username ?: $customer->customer_id }}</td></tr>
<tr><th>Name</th><td>{{ $customer->full_name }}</td></tr>
@if($price === null || auth()->user()->can('client.info'))
<tr><th>Mobile No</th><td>{{ $customer->phone_primary }}</td></tr>
@endif
<tr><th>Plan</th><td>{{ $customer->package->name }}</td></tr>
<tr><th>Monthly bill</th><td>{{ $bill }}</td></tr>
<tr><th>Current expiry</th><td>{{ $customer->formattedExpiry('d-m-Y') ?: '—' }}</td></tr>
@if($online)
<tr><th>Advance balance</th><td>{{ number_format($quote['balance']/100,2) }} Tk (unchanged)</td></tr>
<tr><th>Payable amount</th><td><strong>{{ $bill }}</strong></td></tr>
<tr><th>New expiry</th><td>{{ $quote['next'] }}</td></tr>
@else
<tr><th>New expiry</th><td><strong style="color:#16a379" id="next">{{ $quote['next'] }}</strong></td></tr>
<tr><th>Protocol / Billing cycle</th><td>{{ strtoupper($customer->connection_type) }} · {{ $customer->package->validityLabel(\App\Models\Package::calendarNow()) }}</td></tr>
<tr><th><label for="months">No of months</label></th><td><select id="months" name="months">
@foreach(range(1,12) as $n)
<option value="{{ $n }}" data-until="{{ $base->addMonthsNoOverflow($n)->toDateString() }}">{{ $n }}</option>
@endforeach
</select></td></tr>
<tr><th><label for="period">Period</label></th><td><select id="period">
<option value="month">Month</option>
@foreach([20,15,10,7,5,3,1] as $n)
<option value="{{ $base->addDays($n)->toDateString() }}">{{ $n }} {{ $n===1?'Day':'Days' }}</option>
@endforeach
<option value="custom">Custom date</option>
</select></td></tr>
<tr><th><label for="until">Set expire date</label></th><td><input id="until" type="date" name="until" required min="{{ $base->addDay()->toDateString() }}" max="{{ $base->addYearNoOverflow()->toDateString() }}" value="{{ $quote['next'] }}"></td></tr>
@if($price !== null)
<tr><th>My balance</th><td>{{ auth()->user()->balance }} Tk</td></tr>
<tr><th>My monthly price</th><td>{{ number_format($price,2) }} Tk</td></tr>
@endif
<tr><th><label for="remark">Remark</label></th><td><input id="remark" name="remark" maxlength="200" value="Special Renew"></td></tr>
@endif
</table>
@unless($online)
<input type="hidden" name="special" value="1">
<input type="hidden" name="ids[]" value="{{ $customer->id }}">
<input type="hidden" name="pending" value="0">
<label><input type="checkbox" name="send_sms" value="1" checked> Send SMS</label>
<div><a href="{{ $back }}">Back</a> <button>Review Special Renew</button></div>
<script>
(() => {
    const [months, period, until, next] = ['months','period','until','next'].map(id=>document.getElementById(id));
    function refresh() {
        months.disabled = period.value !== 'month';
        if (!months.disabled) until.value = months.selectedOptions[0].dataset.until;
        else if (period.value !== 'custom') until.value = period.value;
        next.textContent = until.value;
    }
    months.onchange = period.onchange = refresh;
    until.oninput = () => { period.value = 'custom'; refresh(); };
    refresh();
})();
</script>
@endunless
</form>
@if($online)
<h2 class="font-semibold">Choose payment option</h2>
@forelse($gateways as $gateway)
<article>
<form method="post" action="{{ route('admin.customers.renew-online',$customer) }}">
@csrf
<input type="hidden" name="token" value="{{ $token }}">
<input type="hidden" name="gateway" value="{{ $gateway->id }}">
<h3 class="font-semibold mb-2">{{ $gateway->display_name }}</h3>
@if(\App\Services\Billing\MerchantRenewal::hosted($gateway))
<label>Email<input type="email" name="email" required></label>
<button>Pay Now</button>
@else
<p style="white-space:pre-line">{{ $gateway->config['instructions'] }}</p>
<label>Merchant transaction ID<input name="reference" required minlength="4" maxlength="100"></label>
<button>Submit for verification</button>
@endif
</form>
</article>
@empty
<p>No live merchant payment option is configured.</p>
@endforelse
<a href="{{ $back }}">Back</a>
@endif
</section>
@endsection
