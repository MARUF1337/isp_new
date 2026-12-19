@extends('layouts.app')
@section('title', 'Edit Router')

@section('content')
@include('admin.partials._page-header', ['title' => 'Edit: ' . $router->name, 'subtitle' => 'Leave password blank to keep the existing one.'])

<div class="max-w-3xl">
    <form method="POST" action="{{ route('admin.routers.update', $router) }}" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-6">
        @csrf
        @method('PUT')
        <div class="grid md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Router Name <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $router->name) }}" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">IP / Hostname <span class="text-rose-500">*</span></label>
                <input type="text" name="host" value="{{ old('host', $router->host) }}" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Protocol <span class="text-rose-500">*</span></label>
                <select name="protocol" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="api" @selected(old('protocol', $router->protocol) === 'api')>API (plain, port 8728)</option>
                    <option value="api-ssl" @selected(old('protocol', $router->protocol) === 'api-ssl')>API-SSL (secure, port 8729)</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">API Port <span class="text-rose-500">*</span></label>
                <input type="number" name="port" value="{{ old('port', $router->port) }}" min="1" max="65535" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">API Username <span class="text-rose-500">*</span></label>
                <input type="text" name="username" value="{{ old('username', $router->username) }}" required class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">API Password</label>
                <input type="password" name="password" placeholder="•••••• (unchanged)" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Zone</label>
                <select name="zone_id" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    <option value="">— None —</option>
                    @foreach($zones as $zone)
                        <option value="{{ $zone->id }}" @selected(old('zone_id', $router->zone_id) == $zone->id)>{{ $zone->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Connection Timeout (seconds)</label>
                <input type="number" name="connection_timeout" value="{{ old('connection_timeout', $router->connection_timeout) }}" min="1" max="120" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Location</label>
                <input type="text" name="location" value="{{ old('location', $router->location) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
            </div>
            <div class="flex items-end">
                <label class="inline-flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="hidden" name="is_enabled" value="0">
                    <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $router->is_enabled)) class="rounded border-gray-300 text-sky-600"> Enabled
                </label>
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Description</label>
            <textarea name="description" rows="2" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">{{ old('description', $router->description) }}</textarea>
        </div>
        <div class="flex items-center gap-3 pt-2 border-t border-gray-200 dark:border-gray-700">
            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 bg-sky-600 text-white text-sm font-medium rounded-lg hover:bg-sky-700">
                <i data-lucide="save" class="w-4 h-4"></i>Update Router
            </button>
            <a href="{{ route('admin.routers.index') }}" class="text-sm text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">Cancel</a>
        </div>
    </form>
</div>
@endsection
