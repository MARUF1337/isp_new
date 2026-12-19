@extends('layouts.app')
@section('title', $zone->name)

@section('content')
@include('admin.partials._page-header', ['title' => 'Zone: ' . $zone->name, 'subtitle' => $zone->customers_count . ' customers · ' . $zone->branches->count() . ' branches', 'createRoute' => 'admin.zones.edit', 'createLabel' => 'Edit Zone'])

<div class="grid lg:grid-cols-2 gap-6">
    @foreach($zone->branches as $branch)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                    <i data-lucide="git-branch" class="w-4 h-4 text-sky-500"></i>{{ $branch->name }}
                </h2>
                <form method="POST" action="{{ route('admin.zones.branches.destroy', [$zone, $branch]) }}" onsubmit="return confirm('Delete branch?')">
                    @csrf @method('DELETE')
                    <button class="p-1.5 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10 rounded"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                </form>
            </div>

            {{-- Sub-zones --}}
            <ul class="space-y-1.5 mb-3">
                @forelse($branch->subZones as $subZone)
                    <li class="flex items-center justify-between text-sm pl-6">
                        <span class="text-gray-600 dark:text-gray-300 flex items-center gap-1.5"><i data-lucide="chevron-right" class="w-3 h-3 text-gray-400"></i>{{ $subZone->name }}</span>
                        <form method="POST" action="{{ route('admin.zones.subzones.destroy', [$zone, $branch, $subZone]) }}">
                            @csrf @method('DELETE')
                            <button class="p-1 text-rose-400 hover:text-rose-600 rounded"><i data-lucide="x" class="w-3.5 h-3.5"></i></button>
                        </form>
                    </li>
                @empty
                    <li class="text-xs text-gray-400 pl-6">No sub-zones</li>
                @endforelse
            </ul>

            <form method="POST" action="{{ route('admin.zones.branches.subzones.store', [$zone, $branch]) }}" class="flex gap-2">
                @csrf
                <input type="text" name="name" required placeholder="New sub-zone name" class="flex-1 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm py-1.5">
                <button class="px-3 py-1.5 rounded-lg bg-gray-800 dark:bg-gray-700 text-white text-xs font-medium hover:bg-gray-700">Add</button>
            </form>
        </div>
    @endforeach

    {{-- Add branch --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-dashed border-gray-300 dark:border-gray-600 p-5">
        <h2 class="font-semibold text-gray-900 dark:text-white mb-3 flex items-center gap-2"><i data-lucide="plus" class="w-4 h-4 text-sky-500"></i>Add Branch</h2>
        <form method="POST" action="{{ route('admin.zones.branches.store', $zone) }}" class="flex gap-2">
            @csrf
            <input type="text" name="name" required placeholder="Branch name" class="flex-1 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            <button class="px-4 py-2 rounded-lg bg-sky-600 text-white text-sm font-medium hover:bg-sky-700">Add</button>
        </form>
    </div>
</div>
@endsection
