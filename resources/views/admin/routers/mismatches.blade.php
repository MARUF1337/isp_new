@extends('layouts.app')
@section('title', 'Mismatches: ' . $router->name)

@section('content')
@include('admin.partials._page-header', ['title' => 'DB ↔ Router Mismatch Check', 'subtitle' => $router->name])

@php $total = count($mismatches['missing'] ?? []) + count($mismatches['profile_mismatch'] ?? []) + count($mismatches['status_mismatch'] ?? []); @endphp

@if($total === 0)
    <div class="bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-800 rounded-xl p-6 text-center">
        <i data-lucide="check-circle-2" class="w-10 h-10 text-emerald-500 mx-auto"></i>
        <p class="mt-3 font-medium text-emerald-800 dark:text-emerald-300">All managed accounts match the router.</p>
        <p class="text-sm text-emerald-700/70 dark:text-emerald-400/70 mt-1">No missing secrets, profile or status drift detected.</p>
    </div>
@else
    <div class="space-y-6">
        @foreach(['missing' => 'Missing on Router (in DB, not on router)', 'profile_mismatch' => 'Profile Mismatch', 'status_mismatch' => 'Status Mismatch'] as $key => $label)
            @if(!empty($mismatches[$key]))
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
                    <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                        <h2 class="font-semibold text-gray-900 dark:text-white">{{ $label }}</h2>
                        <span class="text-xs px-2 py-0.5 rounded bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400">{{ count($mismatches[$key]) }}</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                                <th class="text-left px-4 py-2.5 font-medium">Customer</th>
                                <th class="text-left px-4 py-2.5 font-medium">Username</th>
                                <th class="text-left px-4 py-2.5 font-medium">Detail</th>
                            </tr></thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach($mismatches[$key] as $row)
                                    <tr>
                                        <td class="px-4 py-2.5 font-medium">{{ $row['customer_id'] ?? '—' }}</td>
                                        <td class="px-4 py-2.5">{{ $row['username'] ?? '—' }}</td>
                                        <td class="px-4 py-2.5 text-xs text-gray-500">
                                            {{ $row['db_status'] ?? ($row['router_profile'] ?? ($row['router_status'] ?? '')) }}
                                            @isset($row['expected_profile']) → expected {{ $row['expected_profile'] }} @endisset
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
@endif

<div class="mt-6">
    <a href="{{ route('admin.routers.show', $router) }}" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700"><i data-lucide="arrow-left" class="w-4 h-4"></i>Back to router</a>
</div>
@endsection
