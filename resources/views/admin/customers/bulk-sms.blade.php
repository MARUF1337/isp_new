@extends('layouts.app')
@section('title', 'Bulk SMS')
@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-semibold">Bulk SMS</h1>
    <span class="text-sm text-gray-500">{{ config('app.name') }} &nbsp; › &nbsp; Modules &nbsp; › &nbsp; Bulk SMS</span>
</div>
<form method="post" action="{{ route('admin.customers.bulk') }}" class="rounded bg-white dark:bg-gray-800 shadow-sm p-6 text-gray-600 dark:text-gray-300"
      x-data="{ templates: @js($templates), sending: false }" @submit="sending = true">
    @csrf
    <input type="hidden" name="action" value="sms">
    <input type="hidden" name="batch" value="{{ Str::uuid() }}">
    @foreach($customers as $customer)
        <input type="hidden" name="ids[]" value="{{ $customer->id }}">
    @endforeach
    <div class="overflow-x-auto mt-4 mb-10">
        <table class="w-full text-left border-collapse [&_th]:border [&_td]:border [&_th]:p-1.5 [&_td]:p-1.5">
            <thead class="bg-gray-100 dark:bg-gray-700"><tr><th>SL</th><th>ID</th><th>Name</th><th>Mobile No</th></tr></thead>
            <tbody>
            @foreach($customers as $customer)
                <tr><td>{{ $loop->iteration }}</td><td>{{ $customer->pppoe_username }}</td><td>{{ $customer->full_name }}</td><td>{{ $customer->phone_primary }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <p class="font-medium">Available Placeholders</p>
    <p class="mt-2 text-gray-500 dark:text-gray-400">{ClientName}, {ClientUsername}, {ClientPassword}, {MobileNumber}, {ClientExpireDate}, {BillAmount}, {MonthlyBillAmount}, {PlanName}, {RemainDays}, {ACNumber}, {ISPNickName}, {ISPFullName}, {ISPSupportNumber}</p>
    <label for="template" class="block mt-4 mb-2">Template</label>
    <select id="template" x-ref="template" @change="$refs.body.value = templates[$el.value] || ''" class="w-full border rounded-sm p-2 dark:bg-gray-900">
        <option value="">-- Select Template --</option>
        @foreach($templates as $name => $body)
            <option>{{ $name }}</option>
        @endforeach
    </select>
    <label for="body" class="block mt-4 mb-2">SMS Body</label>
    <textarea id="body" x-ref="body" name="message" required maxlength="500" rows="5" class="w-full border rounded-sm p-2 dark:bg-gray-900">{{ old('message') }}</textarea>
    @error('message')<p class="text-red-500">{{ $message }}</p>@enderror
    <div class="flex flex-wrap items-center justify-end gap-3 mt-6">
        <small class="mr-auto">Available credits: {{ auth()->user()->sms_limit ?? 0 }} · One credit per distinct message per number</small>
        <button type="button" @click="$refs.template.value = ''; $refs.body.value = ''" class="flex items-center gap-2 rounded-sm bg-gray-500 text-white px-4 py-2"><i data-lucide="trash-2" class="w-4 h-4"></i> Clear</button>
        <button type="submit" :disabled="sending" class="flex items-center gap-2 rounded-sm bg-blue-500 text-white px-4 py-2"><i data-lucide="send-horizontal" class="w-4 h-4"></i> Send SMS</button>
    </div>
</form>
@endsection
