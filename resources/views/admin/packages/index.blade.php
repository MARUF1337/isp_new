@extends('layouts.app')
@section('title', 'Package Plan List')

@section('content')
<div class="space-y-4">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-white">Package Plan List</h1>
            <nav class="mt-1 flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
                <span>{{ config('app.name', 'MINJU ISP BILLING') }}</span>
                <i data-lucide="chevron-right" class="w-3 h-3"></i>
                <span>Package Plan List</span>
            </nav>
        </div>
    </div>

    <div class="bg-slate-900/60 backdrop-blur-lg rounded-2xl border border-slate-700/50 overflow-hidden">

        {{-- Toolbar --}}
        <div class="p-4 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.packages.create') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-lg shadow-lg shadow-emerald-500/20 transition-colors">
                <i data-lucide="plus-circle" class="w-4 h-4"></i> Add Plan
            </a>

            <button type="button" id="btnToggleFilter"
                class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-emerald-400 border border-emerald-500/50 hover:bg-emerald-500/10 rounded-lg transition-colors">
                <i data-lucide="filter" class="w-4 h-4"></i> Filter
            </button>
        </div>

        {{-- Filter Section --}}
        <div id="filterPanel" class="px-4 pb-4 hidden">
            <form method="GET" action="{{ route('admin.packages.index') }}" id="filterForm"
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1.5">Server</label>
                    <select name="server"
                        class="w-full px-3 py-2 rounded-lg bg-slate-800 border border-slate-700 text-white text-sm focus:outline-none focus:border-cyan-500">
                        <option value="">Choose Server</option>
                        @foreach($routers as $r)
                        <option value="{{ $r->id }}" @selected($filters['server'] == $r->id)>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1.5">Protocol</label>
                    <select name="protocol"
                        class="w-full px-3 py-2 rounded-lg bg-slate-800 border border-slate-700 text-white text-sm focus:outline-none focus:border-cyan-500">
                        <option value="">All Protocols</option>
                        <option value="pppoe" @selected($filters['protocol'] === 'pppoe')>PPPoE</option>
                        <option value="hotspot" @selected($filters['protocol'] === 'hotspot')>Hotspot</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1.5">Speed</label>
                    <select name="speed"
                        class="w-full px-3 py-2 rounded-lg bg-slate-800 border border-slate-700 text-white text-sm focus:outline-none focus:border-cyan-500">
                        <option value="">All Speeds</option>
                        @foreach($speeds as $s)
                        <option value="{{ $s }}" @selected($filters['speed'] == $s)>{{ number_format($s / 1000, 0) }}Mbps</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1.5">Validity</label>
                    <select name="validity"
                        class="w-full px-3 py-2 rounded-lg bg-slate-800 border border-slate-700 text-white text-sm focus:outline-none focus:border-cyan-500">
                        <option value="">All Validity</option>
                        <option value="months" @selected($filters['validity'] === 'months')>Monthly</option>
                        @foreach($validities as $v)
                        <option value="{{ $v }}" @selected($filters['validity'] == $v)>{{ $v }} Days</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1.5">Price Range</label>
                    <div class="flex gap-2">
                        <input type="number" name="min_price" value="{{ $filters['min_price'] }}" placeholder="Min"
                            class="w-full px-3 py-2 rounded-lg bg-slate-800 border border-slate-700 text-white text-sm placeholder-slate-500 focus:outline-none focus:border-cyan-500">
                        <input type="number" name="max_price" value="{{ $filters['max_price'] }}" placeholder="Max"
                            class="w-full px-3 py-2 rounded-lg bg-slate-800 border border-slate-700 text-white text-sm placeholder-slate-500 focus:outline-none focus:border-cyan-500">
                    </div>
                </div>
                <div class="flex gap-2 sm:col-span-2 lg:col-span-5">
                    <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2 text-sm font-semibold text-white bg-blue-500 hover:bg-blue-600 rounded-lg transition-colors">
                        <i data-lucide="search" class="w-4 h-4"></i> Search
                    </button>
                    <a href="{{ route('admin.packages.index') }}"
                        class="inline-flex items-center gap-2 px-5 py-2 text-sm font-semibold text-white bg-amber-500 hover:bg-amber-600 rounded-lg transition-colors">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i> Reset
                    </a>
                </div>
            </form>
        </div>

        {{-- Search & Per Page --}}
        <div class="px-4 pb-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2 text-sm text-slate-400">
                Show
                <select id="perPage" class="px-2 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-white text-sm focus:outline-none focus:border-cyan-500">
                    @foreach([10, 25, 50, 100] as $n)
                    <option value="{{ $n }}" {{ $perPage == $n ? 'selected' : '' }}>{{ $n }}</option>
                    @endforeach
                </select>
                entries
            </div>
            <div class="flex items-center gap-2">
                <label class="text-sm text-slate-400">Search:</label>
                <input type="text" id="searchInput" value="{{ $filters['search'] }}" placeholder="Search..."
                    class="px-3 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-white text-sm placeholder-slate-500 focus:outline-none focus:border-cyan-500 w-48">
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-800/60 text-slate-400 text-xs uppercase tracking-wider">
                    <tr>
                        @php
                            $cols = [
                                ['key' => null, 'label' => 'SL'],
                                ['key' => 'id', 'label' => 'ID'],
                                ['key' => null, 'label' => 'Server'],
                                ['key' => 'connection_type', 'label' => 'Protocol'],
                                ['key' => 'name', 'label' => 'Name'],
                                ['key' => 'download_speed', 'label' => 'Speed'],
                                ['key' => 'monthly_price', 'label' => 'Price'],
                                ['key' => 'validity', 'label' => 'Validity'],
                                ['key' => 'volume', 'label' => 'Volume'],
                                ['key' => 'customers_count', 'label' => 'Count'],
                                ['key' => 'privacy', 'label' => 'Privacy'],
                                ['key' => 'is_active', 'label' => 'Status'],
                                ['key' => null, 'label' => 'Action'],
                            ];
                        @endphp
                        @foreach($cols as $col)
                        <th class="text-left px-3 py-3 font-semibold whitespace-nowrap">
                            @if($col['key'])
                                <a href="?sort={{ $col['key'] }}&dir={{ ($sort === $col['key'] && $dir === 'asc') ? 'desc' : 'asc' }}&search={{ $filters['search'] }}&per_page={{ $perPage }}&server={{ $filters['server'] }}&protocol={{ $filters['protocol'] }}&speed={{ $filters['speed'] }}&validity={{ $filters['validity'] }}&min_price={{ $filters['min_price'] }}&max_price={{ $filters['max_price'] }}"
                                    class="inline-flex items-center gap-1 hover:text-white transition-colors">
                                    {{ $col['label'] }}
                                    @if($sort === $col['key'])
                                        <i data-lucide="{{ $dir === 'asc' ? 'arrow-up' : 'arrow-down' }}" class="w-3 h-3"></i>
                                    @else
                                        <i data-lucide="arrow-up-down" class="w-3 h-3 opacity-40"></i>
                                    @endif
                                </a>
                            @else
                                {{ $col['label'] }}
                            @endif
                        </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80 text-slate-300">
                    @forelse($packages as $i => $package)
                    <tr class="hover:bg-slate-800/40 transition-colors">
                        <td class="px-3 py-3 text-slate-400">{{ $packages->firstItem() + $i }}</td>
                        <td class="px-3 py-3 text-slate-400 font-mono">{{ $package->id }}</td>
                        <td class="px-3 py-3">{{ $package->router->name ?? '—' }}</td>
                        <td class="px-3 py-3 text-slate-400">{{ $package->connection_type }}</td>
                        <td class="px-3 py-3">
                            <div class="flex items-center gap-2">
                                <span class="w-4 h-4 rounded flex-shrink-0 border border-slate-600"
                                    style="background: {{ $package->color ?? '#94a3b8' }}"></span>
                                <span class="font-medium text-white">{{ $package->name }}</span>
                            </div>
                        </td>
                        <td class="px-3 py-3 text-slate-400">{{ number_format($package->download_speed / 1000, 0) }}Mbps</td>
                        <td class="px-3 py-3 font-semibold text-white">{{ number_format($package->monthly_price, 0) }}</td>
                        <td class="px-3 py-3 text-slate-400">{{ $package->validityLabel($calendar) }}</td>
                        <td class="px-3 py-3 text-slate-400">{{ $package->volume ?? 'Unlimited' }}</td>
                        <td class="px-3 py-3 text-slate-400">{{ $package->customers_count }}</td>
                        <td class="px-3 py-3">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $package->privacy === 'public' ? 'bg-blue-500/15 text-blue-400' : 'bg-slate-600/40 text-slate-400' }}">
                                {{ ucfirst($package->privacy ?? 'private') }}
                            </span>
                        </td>
                        <td class="px-3 py-3">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $package->is_active ? 'bg-emerald-500/15 text-emerald-400' : 'bg-slate-600/40 text-slate-400' }}">
                                {{ $package->is_active ? 'Enabled' : 'Disabled' }}
                            </span>
                        </td>
                        <td class="px-3 py-3">
                            <div class="flex items-center gap-1">
                                <a href="{{ route('admin.packages.show', $package) }}" class="p-1.5 rounded-lg text-slate-400 hover:text-cyan-400 hover:bg-slate-800" title="View customers">
                                    <i data-lucide="users" class="w-4 h-4"></i>
                                </a>
                                <a href="{{ route('admin.packages.edit', $package) }}" class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800" title="Edit">
                                    <i data-lucide="pencil" class="w-4 h-4"></i>
                                </a>
                                <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" class="inline"
                                    onsubmit="return confirm('Delete {{ $package->name }}? This cannot be undone.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-slate-800" title="Delete">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="13" class="px-4 py-10 text-center text-slate-500">
                            No packages found. Click <a href="{{ route('admin.packages.create') }}" class="text-emerald-400 font-semibold">Add Plan</a> to create one.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="px-4 py-3 border-t border-slate-700/50 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-400">
                Showing {{ $packages->firstItem() ?? 0 }} to {{ $packages->lastItem() ?? 0 }} of {{ $packages->total() }} entries
            </p>
            {{ $packages->links() }}
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Toggle filter panel
    document.getElementById('btnToggleFilter')?.addEventListener('click', () => {
        document.getElementById('filterPanel')?.classList.toggle('hidden');
    });

    // Show filter if any filter active
    @if($filters['server'] || $filters['protocol'] || $filters['speed'] || $filters['validity'] || $filters['min_price'] || $filters['max_price'])
    document.getElementById('filterPanel')?.classList.remove('hidden');
    @endif

    // Search with debounce
    let searchTimer;
    document.getElementById('searchInput')?.addEventListener('input', function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            const params = new URLSearchParams(window.location.search);
            params.set('search', this.value);
            params.set('page', '1');
            window.location.search = params.toString();
        }, 500);
    });

    // Per page change
    document.getElementById('perPage')?.addEventListener('change', function () {
        const params = new URLSearchParams(window.location.search);
        params.set('per_page', this.value);
        params.set('page', '1');
        window.location.search = params.toString();
    });
</script>
@endpush
@endsection
