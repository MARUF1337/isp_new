@extends('admin.users.layout')
@section('title','User information')
@section('manager')
<h1>{{ $user->exists?'Edit user':'Add user' }}</h1><section><form method="post" action="{{ $user->exists?route('admin.users.update',$user):route('admin.users.store') }}">@csrf @if($user->exists) @method('PUT') @endif
<div class="grid-fields">
@foreach(['name'=>'Name','brand_name'=>'Brand name','support_number'=>'Support number','custom_id_prefix'=>'Custom ID prefix','upazila'=>'Thana / Upazila','email'=>'Username (email)','phone'=>'Phone','credit_limit'=>'Credit limit','sms_limit'=>'SMS limit'] as $key=>$label)
<label>{{ $label }}<input name="{{ $key }}" type="{{ $key==='email'?'email':(in_array($key,['credit_limit','sms_limit'])?'number':'text') }}" value="{{ old($key,$user->$key??($key==='credit_limit'?0:'')) }}" @required(in_array($key,['name','email','credit_limit'])) @if($key==='credit_limit') max="0" step=".01" @endif></label>
@endforeach
<label>Password<input type="password" name="password" minlength="8" autocomplete="new-password" @required(!$user->exists) placeholder="{{ $user->exists?'Leave blank to keep password':'' }}"></label>
<label>Role<select name="role">@foreach(array_merge(['pop-in-charge','manager','reseller','support'],auth()->user()->hasRole('super-admin')?['admin']:[]) as $role)<option @selected(old('role',$user->getRoleNames()->first())===$role)>{{ $role }}</option>@endforeach</select></label>
<label>Status<select name="is_active"><option value="1" @selected(old('is_active',$user->is_active??1))>Active</option><option value="0" @selected(!old('is_active',$user->is_active??1))>Inactive</option></select></label></div>
<div class="bar"><button class="primary">Save user</button><a href="{{ route('admin.users.index') }}">Back to users</a></div></form></section>
@endsection
