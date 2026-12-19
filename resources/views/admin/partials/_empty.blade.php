{{-- Usage: @include('admin.partials._empty', ['message' => 'No routers yet', 'icon' => 'router']) --}}
<div class="flex flex-col items-center justify-center py-14 text-center">
    <div class="rounded-full bg-gray-100 dark:bg-gray-700/50 p-4">
        <i data-lucide="{{ $icon ?? 'inbox' }}" class="w-8 h-8 text-gray-400"></i>
    </div>
    <p class="mt-4 text-sm font-medium text-gray-600 dark:text-gray-300">{{ $message ?? 'Nothing here yet' }}</p>
    @isset($action)
        <a href="{{ $action }}" class="mt-4 inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg bg-sky-600 text-white hover:bg-sky-700">
            <i data-lucide="plus" class="w-4 h-4"></i>{{ $actionLabel ?? 'Create' }}
        </a>
    @endisset
</div>
