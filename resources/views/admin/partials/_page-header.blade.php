{{-- Usage: @include('admin.partials._page-header', ['title' => 'Routers', 'subtitle' => 'Manage MikroTik routers', 'createRoute' => 'admin.routers.create', 'createLabel' => 'Add Router']) --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $title }}</h1>
        @isset($subtitle)
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $subtitle }}</p>
        @endisset
    </div>
    <div class="flex items-center gap-2">
        @isset($buttons)
            @foreach($buttons as $btn)
                <a href="{{ $btn['route'] }}" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">
                    <i data-lucide="{{ $btn['icon'] }}" class="w-4 h-4"></i>{{ $btn['label'] }}
                </a>
            @endforeach
        @endisset
        @isset($createRoute)
            <a href="{{ route($createRoute) }}" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-sky-600 text-white hover:bg-sky-700 shadow-sm">
                <i data-lucide="plus" class="w-4 h-4"></i>{{ $createLabel ?? 'Create' }}
            </a>
        @endisset
    </div>
</div>
