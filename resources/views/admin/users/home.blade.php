@extends('admin.users.layout')
@section('title','User home')
@section('manager')
<h1>{{ $user->name }}</h1>
@if(session('operator_actor'))<form method="post" action="{{ route('admin.return-admin') }}">@csrf<button>Return to administrator</button></form>@endif
@if($user->isAccountReseller())
<div class="bar">
    <a class="btn" href="{{ route('admin.customers.create') }}">Create New</a>
    <a class="btn" href="{{ route('admin.customers.create',['mode'=>'only']) }}">Create Only</a>
</div>
@endif
@can('account.balance')<section><h2>Account balance</h2>{{ $user->balance }} Tk</section>@endcan
@can('account.plans')<section><h2>Assigned plans</h2>@forelse($plans as $plan)<p>{{ $plan->name }} · {{ $plan->sell_price }} Tk</p>@empty No assigned plans. @endforelse</section>@endcan
<section><h2>Assigned clients</h2>
@if($user->isAccountReseller())
<form id="pop-renew" method="post" action="{{ route('admin.customers.renew-preview') }}">
    @csrf
    <input type="hidden" name="full_month" value="1">
    <select name="pending" aria-label="Account type"><option value="0">Regular accounts</option><option value="1">Pending accounts</option></select>
    <button class="primary">Bulk Renew · Full Month</button>
</form>
@endif
<div class="scroll"><table>@forelse($clients as $client)<tr>@if($user->isAccountReseller())<td><label><input form="pop-renew" type="checkbox" name="ids[]" value="{{ $client->id }}"> {{ $client->status === 'pending_activation' ? 'Pending' : 'Regular' }}</label></td>@endif<td>{{ $client->full_name }}</td><td>{{ $client->connection_type }}</td>@can('client.info')<td>{{ $client->phone_primary }}</td>@endcan @can('client.expiry')<td>{{ $client->expiration_date?->toDateString() }}</td>@endcan
<td><div class="bar">
@foreach(['enable','disable','disconnect'] as $action)
@can($client->connection_type.'.'.$action)<form method="post" action="{{ route('admin.operator.change',[$client,$action]) }}" onsubmit="return confirm('Apply this action to the selected client?')">@csrf<button>{{ ucfirst($action) }}</button></form>@endcan
@endforeach
@can($client->connection_type.'.log')<a href="{{ route('admin.operator.view',[$client,'log']) }}">Sessions</a>@endcan
@if($user->isAccountReseller() && $client->status !== 'pending_activation')
    @include('admin.customers._renew-menu',['customer'=>$client,'operatorMenu'=>true])
@endif
@can('client.print')<a href="{{ route('admin.operator.view',[$client,'print']) }}">Print</a>@endcan
@can('client.update')<details><summary>Edit contact</summary><form method="post" action="{{ route('admin.operator.change',[$client,'update']) }}">@csrf<label>Name<input name="full_name" required value="{{ $client->full_name }}"></label><label>Phone<input name="phone_primary" required value="{{ $client->phone_primary }}"></label><button>Save</button></form></details>@endcan
</div></td></tr>@empty<tr><td>No clients within your permitted plans and zones.</td></tr>@endforelse</table></div>{{ $clients->links() }}</section>
@endsection
