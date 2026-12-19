@extends('layouts.app')
@section('title', $router->name)

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div class="flex items-center gap-3">
        <div class="rounded-xl bg-sky-50 dark:bg-sky-500/10 p-3"><i data-lucide="router" class="w-6 h-6 text-sky-600 dark:text-sky-400"></i></div>
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $router->name }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $router->host }}:{{ $router->port }} · {{ strtoupper($router->protocol) }} @if($router->routeros_version) · RouterOS {{ $router->routeros_version }} @endif</p>
        </div>
        <span class="ml-2">
            @if($router->is_online)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>Online</span>
            @else
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Offline</span>
            @endif
        </span>
    </div>
    <div class="flex items-center gap-2">
        <button type="button" onclick="testConn()" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700">
            <i data-lucide="zap" class="w-4 h-4"></i>Test Connection
        </button>
        <a href="{{ route('admin.routers.diagnose', $router) }}" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700">
            <i data-lucide="stethoscope" class="w-4 h-4"></i>Diagnose
        </a>
        <a href="{{ route('admin.routers.edit', $router) }}" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-sky-600 text-white hover:bg-sky-700">
            <i data-lucide="pencil" class="w-4 h-4"></i>Edit
        </a>
    </div>
</div>

{{-- Quick stats --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    @include('admin.partials._stat-card', ['label' => 'Customers', 'value' => $router->customers_count, 'icon' => 'users', 'color' => 'blue'])
    @include('admin.partials._stat-card', ['label' => 'Packages', 'value' => $router->packages_count, 'icon' => 'package', 'color' => 'violet'])
    @include('admin.partials._stat-card', ['label' => 'Last Seen', 'value' => $router->last_connected_at?->diffForHumans() ?? 'Never', 'icon' => 'clock', 'color' => 'amber'])
    @include('admin.partials._stat-card', ['label' => 'Timeout', 'value' => $router->connection_timeout . 's', 'icon' => 'timer', 'color' => 'slate'])
</div>

{{-- Management tools grid --}}
<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
    @php
        $tools = [
            ['label' => 'PPPoE Secrets', 'desc' => 'All PPP accounts on router', 'icon' => 'key-round', 'route' => 'admin.routers.secrets'],
            ['label' => 'Active Sessions', 'desc' => 'Connected PPPoE/Hotspot users', 'icon' => 'activity', 'route' => 'admin.routers.sessions'],
            ['label' => 'Profiles', 'desc' => 'Existing profiles (read-only)', 'icon' => 'layers', 'route' => 'admin.routers.profiles'],
            ['label' => 'Sync Profiles', 'desc' => 'Import profiles into billing', 'icon' => 'refresh-cw', 'route' => null, 'post' => 'admin.routers.sync-profiles'],
            ['label' => 'Import Preview', 'desc' => 'Preview account import', 'icon' => 'file-search', 'route' => 'admin.routers.sync-preview'],
            ['label' => 'Restore Accounts', 'desc' => 'Push managed accounts to router', 'icon' => 'upload-cloud', 'route' => null, 'post' => 'admin.routers.sync-push'],
            ['label' => 'Mismatches', 'desc' => 'DB vs router drift check', 'icon' => 'git-compare', 'route' => 'admin.routers.mismatches'],
            ['label' => 'DHCP Leases', 'desc' => 'Current DHCP leases', 'icon' => 'network', 'route' => 'admin.routers.dhcp'],
            ['label' => 'Connection Logs', 'desc' => 'Sync history & errors', 'icon' => 'scroll-text', 'route' => 'admin.routers.logs'],
        ];
    @endphp
    @foreach($tools as $tool)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 flex items-center gap-4">
            <div class="rounded-lg bg-gray-100 dark:bg-gray-700/50 p-2.5"><i data-lucide="{{ $tool['icon'] }}" class="w-5 h-5 text-gray-600 dark:text-gray-300"></i></div>
            <div class="flex-1 min-w-0">
                <p class="font-medium text-sm text-gray-900 dark:text-white">{{ $tool['label'] }}</p>
                <p class="text-xs text-gray-500 truncate">{{ $tool['desc'] }}</p>
            </div>
            @if($tool['route'])
                <a href="{{ route($tool['route'], $router) }}" class="p-2 text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-500/10 rounded-md"><i data-lucide="arrow-right" class="w-4 h-4"></i></a>
            @else
                <form method="POST" action="{{ route($tool['post'], $router) }}">
                    @csrf
                    <button type="submit" class="p-2 text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-500/10 rounded-md"><i data-lucide="play" class="w-4 h-4"></i></button>
                </form>
            @endif
        </div>
    @endforeach
</div>

{{-- Reboot (authorized only) --}}
<div class="bg-white dark:bg-gray-800 rounded-xl border border-rose-200 dark:border-rose-800 p-4">
    <div class="flex items-center justify-between gap-4">
        <div>
            <p class="font-medium text-sm text-gray-900 dark:text-white flex items-center gap-2"><i data-lucide="power" class="w-4 h-4 text-rose-500"></i>Router Reboot</p>
            <p class="text-xs text-gray-500 mt-0.5">Requires explicit authorization. All managed sessions will reconnect automatically after boot.</p>
        </div>
        <form method="POST" action="{{ route('admin.routers.reboot', $router) }}" onsubmit="return confirm('Authorize REBOOT of {{ $router->name }}? Connected customers will briefly lose service.')">
            @csrf
            <input type="hidden" name="confirm" value="1">
            <button type="submit" class="px-4 py-2 text-sm font-medium rounded-lg bg-rose-600 text-white hover:bg-rose-700">Reboot</button>
        </form>
    </div>
</div>

{{-- Recent logs --}}
<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 mt-6 overflow-hidden">
    <div class="p-4 border-b border-gray-200 dark:border-gray-700"><h2 class="font-semibold text-gray-900 dark:text-white">Recent Sync Activity</h2></div>
    @if($logs->isEmpty())
        @include('admin.partials._empty', ['message' => 'No sync activity yet'])
    @else
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500"><tr>
                <th class="text-left px-4 py-2.5 font-medium">Time</th><th class="text-left px-4 py-2.5 font-medium">Type</th>
                <th class="text-left px-4 py-2.5 font-medium">Direction</th><th class="text-left px-4 py-2.5 font-medium">Status</th>
                <th class="text-left px-4 py-2.5 font-medium">Success / Failed</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
            @foreach($logs as $log)
                <tr>
                    <td class="px-4 py-2.5 text-gray-500 text-xs">{{ $log->created_at->format('d M H:i') }}</td>
                    <td class="px-4 py-2.5">{{ $log->sync_type }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $log->direction }}</td>
                    <td class="px-4 py-2.5">
                        <span class="px-2 py-0.5 rounded text-xs font-medium {{ $log->status === 'completed' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : ($log->status === 'failed' ? 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400' : 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400') }}">{{ $log->status }}</span>
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $log->success_count }} / {{ $log->failed_count }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>

<div id="testBox" class="hidden mt-4 p-4 rounded-lg border text-sm"></div>
@endsection

@push('scripts')
<script>
async function testConn() {
    const box = document.getElementById('testBox');
    box.className = 'mt-4 p-4 rounded-lg border text-sm bg-gray-50 dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-500';
    box.textContent = 'Testing…';
    try {
        const res = await fetch('{{ url("admin/routers") }}/{{ $router->id }}/test', { method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' }});
        const d = await res.json();
        box.className = d.ok ? 'mt-4 p-4 rounded-lg border text-sm bg-emerald-50 dark:bg-emerald-500/10 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300'
                             : 'mt-4 p-4 rounded-lg border text-sm bg-rose-50 dark:bg-rose-500/10 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300';
        box.textContent = (d.ok ? '✓ ' : '✗ ') + (d.message || d.auth?.message || 'Done.');
    } catch (e) { box.textContent = e.message; }
}
</script>
@endpush
