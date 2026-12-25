@extends('admin.users.layout')
@section('title','Session history')
@section('manager')
<a href="{{ route('admin.operator') }}">← User home</a><h1>{{ $customer->full_name }} · Sessions</h1>
<section><div class="scroll"><table><tr><th>Connected</th><th>Disconnected</th><th>IP</th><th>Status</th></tr>
@forelse($sessions as $session)<tr><td>{{ $session->connected_at }}</td><td>{{ $session->disconnected_at }}</td><td>{{ $session->ip_address }}</td><td>{{ $session->status }}</td></tr>@empty<tr><td colspan="4">No recorded sessions.</td></tr>@endforelse
</table></div>{{ $sessions->links() }}</section>
@endsection
