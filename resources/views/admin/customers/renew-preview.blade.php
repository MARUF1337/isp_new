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
<h1 class="text-xl font-semibold mb-4">Bulk Account Renew</h1>
<section class="renew-review bg-white dark:bg-gray-800">
    <div class="overflow-x-auto">
        <table>
            <thead><tr>
                @foreach(['SL','ID','Name','Plan Name','Prev Expire','Next Expire','Days','Bill (৳)','Charge (৳)'] as $title)
                    <th>{{ $title }}</th>
                @endforeach
            </tr></thead>
            <tbody>
                @foreach($rows as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td><td>{{ $row['id'] }}</td><td>{{ $row['name'] }}</td><td>{{ $row['plan'] }}</td>
                        <td><del style="color:#ef6464">{{ $row['previous'] ?? '—' }}</del></td>
                        <td style="color:#16a379">{{ $row['next'] }}</td><td>{{ $row['days'] }}</td>
                        <td>{{ number_format($row['bill']/100, 2) }}</td><td>0.00</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><th colspan="7">Sub Total</th><td>{{ number_format(array_sum(array_column($rows,'bill'))/100, 2) }}</td><td>0.00</td></tr>
                @foreach(['Available Customer Advance Balance','Remaining Customer Advance Balance After Renew'] as $label)
                    <tr><th colspan="8">{{ $label }}</th><td>{{ number_format(array_sum(array_column($rows,'balance'))/100, 2) }}</td></tr>
                @endforeach
            </tfoot>
        </table>
    </div>
    <p class="text-sm mt-4">Confirm records the bills as cash payments. Customer advances stay unchanged.</p>
    <form method="post" action="{{ route('admin.customers.renew-confirm') }}">
        @csrf
        <input type="hidden" name="batch" value="{{ $batch }}">
        <button type="submit">✓ Confirm</button>
        <a href="{{ route('admin.customers.index', $data['pending'] ? ['status'=>'pending'] : []) }}">× Cancel</a>
    </form>
</section>
@endsection
