@extends('layouts.app')
@section('title', 'Sessions: ' . $router->name)

@section('content')
@include('admin.partials._page-header', ['title' => 'Active Sessions', 'subtitle' => $router->name . ' · ' . count($sessions) . ' connected'])

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    @if(empty($sessions))
        @include('admin.partials._empty', ['message' => 'No active sessions right now'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-2.5 font-medium">User</th>
                    <th class="text-left px-4 py-2.5 font-medium">Address</th>
                    <th class="text-left px-4 py-2.5 font-medium">Uptime</th>
                    <th class="text-left px-4 py-2.5 font-medium">Caller ID (MAC)</th>
                    <th class="text-left px-4 py-2.5 font-medium">Service</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($sessions as $s)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-2.5 font-medium text-gray-900 dark:text-white">{{ $s['name'] ?? '—' }}</td>
                            <td class="px-4 py-2.5">{{ $s['address'] ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-gray-500">{{ $s['uptime'] ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-xs text-gray-500">{{ $s['caller-id'] ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-xs">{{ $s['service'] ?? 'pppoe' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
