@extends('admin.users.layout')
@section('title',$user->name)
@section('manager')
<a href="{{ route('admin.users.index') }}">← Manage users</a><h1>{{ $user->name }}</h1>
<section><div class="grid-fields">@foreach(['Role'=>$user->getRoleNames()->implode(', '),'Mobile'=>$user->phone,'Username'=>$user->email,'Balance'=>$user->balance,'Credit limit'=>$user->credit_limit,'Owner'=>$owner?->name,'Joined'=>$user->created_at] as $key=>$value)<div><small>{{ $key }}</small><p>{{ $value??'—' }}</p></div>@endforeach</div></section>
@php($mutable=!auth()->user()->is($user) && !$user->hasRole('super-admin') && (!$user->hasRole('admin') || auth()->user()->hasRole('super-admin')))
<div class="bar">@if($mutable)<a class="btn" href="{{ route('admin.users.edit',$user) }}">Edit information</a>
@if(!$user->hasRole('admin'))
@foreach(['permissions'=>'Edit permission','plans'=>'Plan permission','zones'=>'Zone permission'] as $key=>$name)<a class="btn" href="{{ route('admin.users.access',[$user,$key]) }}">{{ $name }}</a>@endforeach
@if($user->managed_access && $user->is_active)<form method="post" action="{{ route('admin.users.login',$user) }}">@csrf<button>Login as user</button></form>@endif
@endif
<form method="post" action="{{ route('admin.users.destroy',$user) }}" onsubmit="return confirm('Delete this account?')">@csrf @method('DELETE')<button>Delete</button></form>@endif<a class="btn" href="#log">Login log</a></div>
@if($mutable)<section><details><summary>Balance recharge</summary><form class="bar" method="post" action="{{ route('admin.users.recharge',$user) }}">@csrf<input type="hidden" name="reference" value="{{ old('reference',Illuminate\Support\Str::uuid()) }}"><label>Action<select name="action"><option>credit</option><option>debit</option></select></label><label>Method<select name="method">@foreach(['cash','bank','bkash','nagad'] as $m)<option>{{ $m }}</option>@endforeach</select></label><label>Amount<input type="number" step=".01" min=".01" name="amount" required></label><label>Transaction remarks<input name="remarks" required maxlength="500"></label><button class="primary">Confirm</button></form></details></section>@endif
<section id="log"><h2>Login log</h2><div class="scroll"><table><tr>@foreach(['Time','IP','Browser','OS','Method'] as $h)<th>{{ $h }}</th>@endforeach</tr>@forelse($logs as $log)<tr>@foreach(['created_at','ip','browser','os','method'] as $k)<td>{{ $log->$k }}</td>@endforeach</tr>@empty<tr><td colspan="5">No logins recorded.</td></tr>@endforelse</table></div>{{ $logs->links() }}</section>
@endsection
