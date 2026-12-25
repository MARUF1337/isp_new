@extends('layouts.app')
@section('title', 'Notifications')

@section('content')
<div class="space-y-6">
    @include('admin.partials._page-header', ['title' => 'Notifications', 'subtitle' => 'Broadcast notifications to customers'])

    <div class="bg-slate-900/60 backdrop-blur-lg rounded-2xl border border-slate-700/50 p-6">
        {{-- Filters --}}
        <form method="GET" action="{{ route('admin.notifications.index') }}" class="mb-6 grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Status</label>
                <select name="status" class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
                    <option value="">All</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Category</label>
                <select name="category" class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
                    <option value="">All</option>
                    <option value="general" @selected(request('category') === 'general')>General</option>
                    <option value="maintenance" @selected(request('category') === 'maintenance')>Maintenance</option>
                    <option value="promo" @selected(request('category') === 'promo')>Promo</option>
                    <option value="expiry" @selected(request('category') === 'expiry')>Expiry</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Priority</label>
                <select name="priority" class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
                    <option value="">All</option>
                    <option value="low" @selected(request('priority') === 'low')>Low</option>
                    <option value="normal" @selected(request('priority') === 'normal')>Normal</option>
                    <option value="high" @selected(request('priority') === 'high')>High</option>
                    <option value="urgent" @selected(request('priority') === 'urgent')>Urgent</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Title or message..."
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
            </div>
            <div class="md:col-span-4 flex gap-3">
                <button type="submit"
                    class="px-6 py-2.5 text-sm font-semibold text-white bg-cyan-500 hover:bg-cyan-600 rounded-lg transition-colors">
                    <i data-lucide="filter" class="w-4 h-4 inline"></i> Filter
                </button>
                <a href="{{ route('admin.notifications.index') }}"
                    class="px-6 py-2.5 text-sm font-semibold text-slate-300 bg-slate-700 hover:bg-slate-600 rounded-lg transition-colors">
                    <i data-lucide="x" class="w-4 h-4 inline"></i> Reset
                </a>
            </div>
        </form>

        <div class="flex items-center justify-between mb-4">
            <span class="text-sm text-slate-400">Total: {{ $notifications->total() }} notification(s) · Page {{ $notifications->currentPage() }} of {{ $notifications->lastPage() }}</span>
            <a href="{{ route('admin.notifications.create') }}"
                class="px-4 py-2 text-sm font-semibold text-white bg-cyan-500 hover:bg-cyan-600 rounded-lg transition-colors">
                <i data-lucide="plus" class="w-4 h-4 inline"></i> New Notification
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-700/50">
                        <th class="px-3 py-3 text-left font-medium text-slate-400">#</th>
                        <th class="px-3 py-3 text-left font-medium text-slate-400">Title</th>
                        <th class="px-3 py-3 text-left font-medium text-slate-400">Category</th>
                        <th class="px-3 py-3 text-left font-medium text-slate-400">Priority</th>
                        <th class="px-3 py-3 text-left font-medium text-slate-400">Display</th>
                        <th class="px-3 py-3 text-left font-medium text-slate-400">Target</th>
                        <th class="px-3 py-3 text-left font-medium text-slate-400">Schedule</th>
                        <th class="px-3 py-3 text-left font-medium text-slate-400">Status</th>
                        <th class="px-3 py-3 text-left font-medium text-slate-400">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($notifications as $n)
                    <tr class="border-b border-slate-700/30 hover:bg-slate-800/50">
                        <td class="px-3 py-3 text-slate-400">{{ $n->id }}</td>
                        <td class="px-3 py-3 text-white">
                            @if($n->pinned)<i data-lucide="pin" class="w-3 h-3 inline text-cyan-400"></i> @endif
                            {{ $n->title }}
                        </td>
                        <td class="px-3 py-3 text-slate-400">{{ $n->category }}</td>
                        <td class="px-3 py-3">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-medium
                                @if($n->priority === 'low') bg-slate-700 text-slate-300
                                @elseif($n->priority === 'normal') bg-cyan-500/20 text-cyan-400
                                @elseif($n->priority === 'high') bg-amber-500/20 text-amber-400
                                @else bg-rose-500/20 text-rose-400 @endif">
                                {{ ucfirst($n->priority) }}
                            </span>
                        </td>
                        <td class="px-3 py-3 text-slate-400">{{ ucfirst($n->display_type) }}</td>
                        <td class="px-3 py-3 text-slate-400">{{ $n->target_audience }}</td>
                        <td class="px-3 py-3 text-slate-400 text-xs">
                            {{ $n->start_date?->format('Y-m-d') }} → {{ $n->end_date?->format('Y-m-d') }}
                        </td>
                        <td class="px-3 py-3">
                            <form method="POST" action="{{ route('admin.notifications.toggle', $n) }}" class="inline">
                                @csrf
                                <button type="submit" class="px-2 py-1 rounded-full text-[11px] font-medium
                                    @if($n->status === 'active') bg-emerald-500/20 text-emerald-400 @else bg-slate-700 text-slate-400 @endif">
                                    {{ ucfirst($n->status) }}
                                </button>
                            </form>
                        </td>
                        <td class="px-3 py-3">
                            <div class="flex gap-2">
                                <a href="{{ route('admin.notifications.edit', $n) }}"
                                    class="p-1.5 rounded text-cyan-400 hover:bg-cyan-500/10" title="Edit">
                                    <i data-lucide="edit-2" class="w-4 h-4"></i>
                                </a>
                                <form method="POST" action="{{ route('admin.notifications.destroy', $n) }}" class="inline"
                                    onsubmit="return confirm('Delete this notification?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded text-rose-400 hover:bg-rose-500/10" title="Delete">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-3 py-8 text-center text-slate-500">No notifications found</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $notifications->links() }}
    </div>
</div>
@endsection