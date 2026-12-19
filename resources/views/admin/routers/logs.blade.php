@extends('layouts.app')
@section('title', 'Sync Logs: ' . $router->name)

@section('content')
@include('admin.partials._page-header', ['title' => 'Sync & Error History', 'subtitle' => $router->name])

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    @if($logs->isEmpty())
        @include('admin.partials._empty', ['message' => 'No sync logs yet'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                    <th class="text-left px-4 py-2.5 font-medium">Time</th>
                    <th class="text-left px-4 py-2.5 font-medium">Type</th>
                    <th class="text-left px-4 py-2.5 font-medium">Direction</th>
                    <th class="text-left px-4 py-2.5 font-medium">Status</th>
                    <th class="text-left px-4 py-2.5 font-medium">Total</th>
                    <th class="text-left px-4 py-2.5 font-medium">Success</th>
                    <th class="text-left px-4 py-2.5 font-medium">Failed</th>
                    <th class="text-left px-4 py-2.5 font-medium">Duration</th>
                    <th class="text-left px-4 py-2.5 font-medium">Detail</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($logs as $log)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-2.5 text-xs text-gray-500 whitespace-nowrap">{{ $log->created_at->format('d M Y H:i') }}</td>
                            <td class="px-4 py-2.5">{{ $log->sync_type }}</td>
                            <td class="px-4 py-2.5 text-xs">{{ $log->direction }}</td>
                            <td class="px-4 py-2.5">
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $log->status === 'completed' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : ($log->status === 'failed' ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400' : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400') }}">{{ $log->status }}</span>
                            </td>
                            <td class="px-4 py-2.5">{{ $log->total_records ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-emerald-600">{{ $log->success_count ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-rose-600">{{ $log->failed_count ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-xs">{{ $log->duration_ms ? $log->duration_ms . ' ms' : '—' }}</td>
                            <td class="px-4 py-2.5 text-xs text-gray-500 max-w-64 truncate" title="{{ json_encode($log->details) }}">{{ json_encode($log->details) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">{{ $logs->links() }}</div>
    @endif
</div>
@endsection
