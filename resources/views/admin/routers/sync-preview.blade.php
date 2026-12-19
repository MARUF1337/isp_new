@extends('layouts.app')
@section('title', 'Sync Preview: ' . $router->name)

@section('content')
@include('admin.partials._page-header', ['title' => 'Import Preview', 'subtitle' => $router->name . ' · ' . count($preview) . ' PPP secrets found on router'])

<div class="bg-sky-50 dark:bg-sky-500/10 border border-sky-200 dark:border-sky-800 rounded-xl p-4 mb-6 text-sm text-sky-800 dark:text-sky-300 flex items-start gap-3">
    <i data-lucide="info" class="w-4 h-4 mt-0.5 flex-shrink-0"></i>
    <p>Unmanaged accounts (no MINJU comment) are <strong>never modified</strong>. Accounts matching a billing customer are linked; unknown unmanaged accounts stay untouched on the router.</p>
</div>

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    @if(empty($preview))
        @include('admin.partials._empty', ['message' => 'No PPP secrets found on router'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-2.5 font-medium">Username</th>
                    <th class="text-left px-4 py-2.5 font-medium">Profile</th>
                    <th class="text-left px-4 py-2.5 font-medium">Disabled</th>
                    <th class="text-left px-4 py-2.5 font-medium">In Billing DB</th>
                    <th class="text-left px-4 py-2.5 font-medium">Customer</th>
                    <th class="text-left px-4 py-2.5 font-medium">Action on Import</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($preview as $row)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-2.5 font-medium text-gray-900 dark:text-white">{{ $row['username'] }}</td>
                            <td class="px-4 py-2.5">{{ $row['profile'] ?: '—' }}</td>
                            <td class="px-4 py-2.5">{{ $row['disabled'] ? 'Yes' : 'No' }}</td>
                            <td class="px-4 py-2.5">{{ $row['in_db'] ? 'Yes' : 'No' }}</td>
                            <td class="px-4 py-2.5 text-xs text-gray-500">{{ $row['db_customer_id'] ?? '—' }}</td>
                            <td class="px-4 py-2.5">
                                @php
                                    $actionStyles = [
                                        'link_existing' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400',
                                        'skip' => 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400',
                                        'suggest_create' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400',
                                    ];
                                @endphp
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $actionStyles[$row['action']] ?? '' }}">{{ str_replace('_', ' ', $row['action']) }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="mt-6 flex gap-3">
    <form method="POST" action="{{ route('admin.routers.sync-push', $router) }}" onsubmit="return confirm('Push managed accounts to the router? This creates/enables MINJU-managed secrets only.')">
        @csrf
        <input type="hidden" name="confirm" value="1">
        <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-sky-600 text-white hover:bg-sky-700"><i data-lucide="upload-cloud" class="w-4 h-4"></i>Restore Managed Accounts</button>
    </form>
    <a href="{{ route('admin.routers.show', $router) }}" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700">Back</a>
</div>
@endsection
