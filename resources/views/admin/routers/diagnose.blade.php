@extends('layouts.app')
@section('title', 'Diagnose: ' . $router->name)

@section('content')
@include('admin.partials._page-header', ['title' => 'Connection Diagnostics', 'subtitle' => $router->name . ' · ' . $router->host . ':' . $router->port])

<div class="max-w-3xl space-y-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 divide-y divide-gray-200 dark:divide-gray-700">
        @php
            $steps = [
                'dns' => ['DNS Resolution', 'globe'],
                'tcp' => ['TCP Connectivity (port ' . $router->port . ')', 'plug'],
                'tls' => ['TLS Handshake', 'lock'],
                'auth' => ['API Authentication', 'key-round'],
                'permissions' => ['API Permissions (read policy)', 'shield-check'],
            ];
        @endphp
        @foreach($steps as $key => $meta)
            <div class="flex items-center gap-4 p-4">
                <div class="rounded-lg bg-gray-100 dark:bg-gray-700/50 p-2"><i data-lucide="{{ $meta[1] }}" class="w-4 h-4 text-gray-500"></i></div>
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $meta[0] }}</p>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $result[$key]['message'] ?? 'Not checked (skipped).' }}</p>
                </div>
                @if($result[$key] ?? null)
                    <span class="px-2 py-1 rounded-full text-xs font-medium {{ ($result[$key]['ok'] ?? false) ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400' }}">
                        {{ ($result[$key]['ok'] ?? false) ? 'PASS' : 'FAIL' }}
                    </span>
                @else
                    <span class="px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400">SKIP</span>
                @endif
            </div>
        @endforeach
        <div class="flex items-center gap-4 p-4">
            <div class="rounded-lg bg-gray-100 dark:bg-gray-700/50 p-2"><i data-lucide="timer" class="w-4 h-4 text-gray-500"></i></div>
            <div class="flex-1">
                <p class="text-sm font-medium text-gray-900 dark:text-white">Response Time</p>
                <p class="text-xs text-gray-500 mt-0.5">{{ $result['response_ms'] ? $result['response_ms'] . ' ms' : 'No successful response.' }}</p>
            </div>
        </div>
    </div>

    @if($result['ok'] ?? false)
        <div class="bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-800 rounded-xl p-4">
            <p class="font-medium text-emerald-800 dark:text-emerald-300 flex items-center gap-2"><i data-lucide="check-circle-2" class="w-4 h-4"></i>Router healthy</p>
            @if(isset($result['system']))
                <div class="mt-3 grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
                    <div><p class="text-xs text-emerald-700/70 dark:text-emerald-400/70">Board</p><p class="font-medium text-emerald-900 dark:text-emerald-200">{{ $result['system']['board_name'] ?? '—' }}</p></div>
                    <div><p class="text-xs text-emerald-700/70 dark:text-emerald-400/70">RouterOS</p><p class="font-medium text-emerald-900 dark:text-emerald-200">{{ $result['system']['version'] ?? '—' }}</p></div>
                    <div><p class="text-xs text-emerald-700/70 dark:text-emerald-400/70">CPU Load</p><p class="font-medium text-emerald-900 dark:text-emerald-200">{{ $result['system']['cpu_load'] ?? '—' }}%</p></div>
                    <div><p class="text-xs text-emerald-700/70 dark:text-emerald-400/70">Uptime</p><p class="font-medium text-emerald-900 dark:text-emerald-200">{{ $result['system']['uptime'] ?? '—' }}</p></div>
                </div>
            @endif
        </div>
    @else
        <div class="bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-800 rounded-xl p-4">
            <p class="font-medium text-amber-800 dark:text-amber-300 flex items-center gap-2"><i data-lucide="help-circle" class="w-4 h-4"></i>Likely cause</p>
            <ul class="mt-2 list-disc pl-5 text-sm text-amber-800 dark:text-amber-300 space-y-1">
                @if(($result['dns']['ok'] ?? true) === false)
                    <li>Hostname does not resolve from the hosting server — verify the DNS name, or use the router's public IP directly.</li>
                @elseif(($result['tcp']['ok'] ?? true) === false)
                    <li>TCP connection failed. This is usually one of:
                        <ul class="list-circle pl-5 mt-1 space-y-0.5">
                            <li>Hosting provider blocks outbound connections on custom API ports (check with cPanel host; many only allow 80/443 outbound)</li>
                            <li>Router firewall restricts the API service to specific source IPs</li>
                            <li>Wrong port — confirm the API service is enabled on {{ $router->port }} (default 8728/8729)</li>
                        </ul>
                    </li>
                @elseif(($result['auth']['ok'] ?? true) === false)
                    <li>Authentication failed — verify API username/password and that the user has API + read/write policy.</li>
                @elseif(($result['permissions']['ok'] ?? true) === false)
                    <li>Connected, but the API user lacks read policy for required menus.</li>
                @endif
                <li>Tip: some shared hosts require opening an outbound-port ticket; the router itself may also need <code>/ip firewall filter</code> rules allowing your host's IP.</li>
            </ul>
        </div>
    @endif

    <div class="flex gap-3">
        <a href="{{ route('admin.routers.show', $router) }}" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700"><i data-lucide="arrow-left" class="w-4 h-4"></i>Back to router</a>
        <form method="POST" action="">
            @csrf
            <button type="submit" onclick="location.reload(); return false;" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-sky-600 text-white hover:bg-sky-700"><i data-lucide="refresh-cw" class="w-4 h-4"></i>Re-run Diagnostics</button>
        </form>
    </div>
</div>
@endsection
