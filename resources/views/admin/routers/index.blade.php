@extends('layouts.app')
@section('title', 'Routers')

@section('content')
@include('admin.partials._page-header', ['title' => 'MikroTik Routers', 'subtitle' => 'API-based management — RouterOS 6 & 7', 'createRoute' => 'admin.routers.create', 'createLabel' => 'Add Router'])

{{-- Stats --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    @php
        $onlineCount = $routers->where('is_online', true)->count();
        $offlineCount = $routers->where('is_online', false)->count();
        $totalCustomers = $routers->sum('customers_count');
    @endphp
    @include('admin.partials._stat-card', ['label' => 'Total Routers', 'value' => $routers->count(), 'icon' => 'router', 'color' => 'blue'])
    @include('admin.partials._stat-card', ['label' => 'Online', 'value' => $onlineCount, 'icon' => 'wifi', 'color' => 'green'])
    @include('admin.partials._stat-card', ['label' => 'Offline', 'value' => $offlineCount, 'icon' => 'wifi-off', 'color' => 'red'])
    @include('admin.partials._stat-card', ['label' => 'Total Customers', 'value' => $totalCustomers, 'icon' => 'users', 'color' => 'violet'])
</div>

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
        <h2 class="font-semibold text-gray-900 dark:text-white">All Routers</h2>
        <span class="text-xs text-gray-500 dark:text-gray-400">Last sync shown per router</span>
    </div>

    @if($routers->isEmpty())
        @include('admin.partials._empty', ['message' => 'No routers configured yet', 'icon' => 'router', 'action' => route('admin.routers.create'), 'actionLabel' => 'Add your first router'])
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500 dark:text-gray-400">
                    <tr>
                        <th class="text-left px-4 py-3 font-medium">Router</th>
                        <th class="text-left px-4 py-3 font-medium">Host / Port</th>
                        <th class="text-left px-4 py-3 font-medium">Protocol</th>
                        <th class="text-left px-4 py-3 font-medium">RouterOS</th>
                        <th class="text-left px-4 py-3 font-medium">Status</th>
                        <th class="text-left px-4 py-3 font-medium">Customers</th>
                        <th class="text-left px-4 py-3 font-medium">Last Seen</th>
                        <th class="text-right px-4 py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach($routers as $router)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.routers.show', $router) }}" class="font-medium text-gray-900 dark:text-white hover:text-sky-600">{{ $router->name }}</a>
                                @if($router->location)
                                    <p class="text-xs text-gray-500">{{ $router->location }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $router->host }}:{{ $router->port }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded text-xs font-medium {{ $router->protocol === 'api-ssl' ? 'bg-violet-50 text-violet-700 dark:bg-violet-500/10 dark:text-violet-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}">
                                    {{ $router->protocol === 'api-ssl' ? 'API-SSL' : 'API' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $router->routeros_version ?? '—' }}</td>
                            <td class="px-4 py-3">
                                @if(!$router->is_enabled)
                                    <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400"><span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>Disabled</span>
                                @elseif($router->is_online)
                                    <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>Online</span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-full text-xs font-medium bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Offline</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $router->customers_count }}</td>
                            <td class="px-4 py-3 text-xs text-gray-500">{{ $router->last_connected_at?->diffForHumans() ?? 'Never' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" data-test-router="{{ $router->id }}" class="p-2 rounded-md text-gray-400 hover:text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-500/10" title="Test connection">
                                        <i data-lucide="zap" class="w-4 h-4"></i>
                                    </button>
                                    <a href="{{ route('admin.routers.diagnose', $router) }}" class="p-2 rounded-md text-gray-400 hover:text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-500/10" title="Diagnose">
                                        <i data-lucide="stethoscope" class="w-4 h-4"></i>
                                    </a>
                                    <a href="{{ route('admin.routers.edit', $router) }}" class="p-2 rounded-md text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700" title="Edit">
                                        <i data-lucide="pencil" class="w-4 h-4"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div id="testResult" class="hidden mt-4 p-4 rounded-lg border text-sm"></div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-test-router]').forEach(btn => {
    btn.addEventListener('click', async () => {
        const id = btn.dataset.testRouter;
        const box = document.getElementById('testResult');
        box.className = 'mt-4 p-4 rounded-lg border text-sm bg-gray-50 dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-500';
        box.textContent = 'Testing connection…';
        btn.disabled = true;
        try {
            const res = await fetch(`{{ url('admin') }}/routers/${id}/test`, { method: 'POST', headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                'Accept': 'application/json' }});
            const data = await res.json();
            box.className = data.ok
                ? 'mt-4 p-4 rounded-lg border text-sm bg-emerald-50 dark:bg-emerald-500/10 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300'
                : 'mt-4 p-4 rounded-lg border text-sm bg-rose-50 dark:bg-rose-500/10 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300';
            box.textContent = (data.ok ? '✓ ' : '✗ ') + (data.message || (data.auth?.message ?? 'Unknown response'));
            setTimeout(() => location.reload(), 1500);
        } catch (e) {
            box.textContent = 'Request failed: ' + e.message;
        }
        btn.disabled = false;
    });
});
</script>
@endpush
