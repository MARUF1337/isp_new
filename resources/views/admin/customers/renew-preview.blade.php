@extends('layouts.app')
@section('title', 'Bulk Account Renew')
@push('styles')
<style>
.renew-review {padding: clamp(12px,3vw,36px);border-radius:6px}
.renew-review table {width:100%;font-size:14px;white-space:nowrap;text-align:left}
.renew-review :is(th,td) {border:1px solid #94a3b855;padding:8px}
.renew-review thead {background:#94a3b81a}
.renew-review tfoot th {text-align:right}
.renew-review form {display:flex;justify-content:center;gap:16px;margin-top:24px}
.renew-review :is(button,a) {padding:10px 18px;border-radius:4px;background:#94a3b822}
.renew-review button {background:#159972;color:white}
</style>
@endpush
@section('content')
<h1 class="text-xl font-semibold mb-4">{{ isset($data['special']) ? 'Review Special Renew' : 'Bulk Account Renew' }}</h1>
@if(isset($data['special']))
    <p class="mb-4">{{ $data['remark'] ?? 'Special Renew' }} · SMS {{ empty($data['send_sms']) ? 'off' : 'on' }} · Expiry time matches the confirmation time.</p>
@endif
@php $operator = $data['operator']; @endphp
@if(isset($data['full_month']))
    <p class="mb-4">Full Month · {{ $operator ? 'POP balance' : 'Cash' }} · Expiry time matches the confirmation time.</p>
@endif
<section class="renew-review bg-white dark:bg-gray-800">
    <div class="overflow-x-auto">
        <table>
            <thead><tr>
                @foreach(['SL','ID','Name','Plan Name','Prev Expire','Next Expire','Days','Bill (৳)',$operator ? 'POP debit (৳)' : 'Charge (৳)'] as $title)
                    <th>{{ $title }}</th>
                @endforeach
            </tr></thead>
            <tbody>
                @foreach($rows as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td><td>{{ $row['id'] }}</td><td>{{ $row['name'] }}</td><td>{{ $row['plan'] }}</td>
                        <td><del style="color:#ef6464">{{ $row['previous'] ?? '—' }}</del></td>
                        <td style="color:#16a379">{{ $row['next'] }}</td><td>{{ $row['days'] }}</td>
                        <td>{{ number_format($row['bill']/100, 2) }}</td><td>{{ number_format(($row['debit'] ?? 0)/100, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><th colspan="7">Sub Total</th><td>{{ number_format(array_sum(array_column($rows,'bill'))/100, 2) }}</td><td>{{ number_format(array_sum(array_column($rows,'debit'))/100, 2) }}</td></tr>
                @if(!$operator)
                    <tr><th colspan="8">Customer advance balance (unchanged)</th><td>{{ number_format(array_sum(array_column($rows,'balance'))/100, 2) }}</td></tr>
                @endif
            </tfoot>
        </table>
    </div>
    <p class="text-sm mt-4">{{ $operator ? 'Confirm deducts the assigned plan prices from your balance.' : 'Confirm records cash payments. No wallet balance will be deducted.' }}</p>
    <form method="post" action="{{ route('admin.customers.renew-confirm') }}">
        @csrf
        <input type="hidden" name="batch" value="{{ $batch }}">
        <button type="submit">✓ Confirm</button>
        <a href="{{ $operator ? route('admin.operator') : route('admin.customers.index', $data['pending'] ? ['status'=>'pending'] : []) }}">× Cancel</a>
    </form>
</section>
@endsection
