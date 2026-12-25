@extends('admin.users.layout')
@section('title','Manage Users')
@section('manager')
<h1>Manage Users</h1>
<section>
<div class="bar"><a class="btn primary" href="{{ route('admin.users.create') }}">Add user</a><a class="btn" href="{{ route('admin.users.export',request()->query()) }}">Export CSV</a></div>
<form class="bar" method="get">
<label>Search<input name="search" value="{{ request('search') }}" placeholder="Name, username or phone"></label>
@foreach(['owner_id'=>['Main POP',$owners],'role'=>['Role',$roles->combine($roles)],'is_active'=>['Status',[1=>'Active',0=>'Inactive']],'balance'=>['Balance',['positive'=>'Positive','negative'=>'Negative','zero'=>'Zero']],'rows'=>['Rows',[10=>10,20=>20,50=>50,100=>100]]] as $key=>[$label,$options])
<label>{{ $label }}<select name="{{ $key }}">@if($key!=='rows')<option value="">All</option>@endif @foreach($options as $value=>$caption)<option value="{{ $value }}" @selected((string)request($key,$key==='rows'?20:'')===(string)$value)>{{ $caption }}</option>@endforeach</select></label>
@endforeach<button>Search</button></form>
<div class="scroll"><table><thead><tr>@foreach(['ID','User','Username','Role','Balance','Limit','Phone','Status','Actions'] as $h)<th>{{ $h }}</th>@endforeach</tr></thead><tbody>
@forelse($users as $u)<tr><td>{{ $u->id }}</td><td><a href="{{ route('admin.users.show',$u) }}">{{ $u->name }}</a></td><td>{{ $u->email }}</td><td>{{ $u->getRoleNames()->implode(', ') }}</td><td>{{ $u->balance }}</td><td>{{ $u->credit_limit }}</td><td>{{ $u->phone }}</td><td>{{ $u->is_active?'Active':'Inactive' }}</td><td><a href="{{ route('admin.users.show',$u) }}">Manage</a></td></tr>@empty<tr><td colspan="9">No matching users.</td></tr>@endforelse
</tbody></table></div>{{ $users->links() }}</section>
@endsection
