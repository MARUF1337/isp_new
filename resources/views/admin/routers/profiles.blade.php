@extends('layouts.app')
@section('title', 'Profiles: ' . $router->name)

@section('content')
@include('admin.partials._page-header', ['title' => 'MikroTik Profiles', 'subtitle' => $router->name . ' — read-only view of existing profiles. MINJU never creates or modifies profiles.'])

<form method="POST" action="{{ route('admin.routers.sync-profiles', $router) }}" class="mb-6">
    @csrf
    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-sky-600 text-white hover:bg-sky-700">
        <i data-lucide="download-cloud" class="w-4 h-4"></i>Import Profiles into Billing
    </button>
</form>

<div class="grid lg:grid-cols-2 gap-6">
    @foreach(['pppoe' => 'PPPoE Profiles', 'hotspot' => 'Hotspot Profiles'] as $type => $label)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                <h2 class="font-semibold text-gray-900 dark:text-white">{{ $label }}</h2>
                <span class="text-xs px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-500">{{ count($profiles[$type]) }} found</span>
            </div>
            @if(empty($profiles[$type]))
                @include('admin.partials._empty', ['message' => 'No ' . $type . ' profiles exist on this router'])
            @else
                <div class="overflow-x-auto max-h-96">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                            <th class="text-left px-4 py-2.5 font-medium">Name</th>
                            <th class="text-left px-4 py-2.5 font-medium">Rate Limit</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach($profiles[$type] as $p)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                    <td class="px-4 py-2.5 font-medium text-gray-900 dark:text-white">{{ $p['name'] ?? '—' }}</td>
                                    <td class="px-4 py-2.5 text-gray-500 text-xs">{{ $p['rate-limit'] ?? ($p['rate_limit'] ?? '—') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endforeach
</div>
@endsection
