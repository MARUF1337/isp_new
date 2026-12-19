@extends('layouts.app')
@section('title', 'PPPoE Secrets: ' . $router->name)

@section('content')
@include('admin.partials._page-header', ['title' => 'PPPoE Secrets', 'subtitle' => $router->name . ' · ' . count($secrets) . ' accounts on router'])

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    @if(empty($secrets))
        @include('admin.partials._empty', ['message' => 'No PPP secrets on this router'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-2.5 font-medium">Username</th>
                    <th class="text-left px-4 py-2.5 font-medium">Profile</th>
                    <th class="text-left px-4 py-2.5 font-medium">Service</th>
                    <th class="text-left px-4 py-2.5 font-medium">Disabled</th>
                    <th class="text-left px-4 py-2.5 font-medium">Comment</th>
                    <th class="text-left px-4 py-2.5 font-medium">Managed</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($secrets as $s)
                        @php $managed = str_starts_with($s['comment'] ?? '', 'MINJU:'); @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-2.5 font-medium text-gray-900 dark:text-white">{{ $s['name'] ?? '—' }}</td>
                            <td class="px-4 py-2.5">{{ $s['profile'] ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-xs text-gray-500">{{ $s['service'] ?? 'pppoe' }}</td>
                            <td class="px-4 py-2.5">
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ ($s['disabled'] ?? 'false') === 'true' ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' }}">
                                    {{ ($s['disabled'] ?? 'false') === 'true' ? 'Yes' : 'No' }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-xs text-gray-500 max-w-48 truncate">{{ $s['comment'] ?? '' }}</td>
                            <td class="px-4 py-2.5">
                                @if($managed)
                                    <span class="px-2 py-0.5 rounded text-xs font-medium bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-400">MINJU</span>
                                @else
                                    <span class="px-2 py-0.5 rounded text-xs bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400">Unmanaged</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
