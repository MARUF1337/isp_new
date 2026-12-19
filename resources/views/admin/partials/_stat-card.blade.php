{{-- Usage: @include('admin.partials._stat-card', ['label' => 'Total Customers', 'value' => $n, 'icon' => 'users', 'color' => 'blue', 'sub' => '+3 today']) --}}
@php
$colors = [
    'blue'   => 'bg-sky-50 text-sky-600 dark:bg-sky-500/10 dark:text-sky-400',
    'green'  => 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400',
    'red'    => 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400',
    'amber'  => 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400',
    'violet' => 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400',
    'cyan'   => 'bg-cyan-50 text-cyan-600 dark:bg-cyan-500/10 dark:text-cyan-400',
    'slate'  => 'bg-gray-100 text-gray-600 dark:bg-gray-700/40 dark:text-gray-300',
];
$c = $colors[$color ?? 'blue'] ?? $colors['blue'];
@endphp
<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 hover:shadow-md transition-shadow">
    <div class="flex items-start justify-between">
        <div>
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide">{{ $label }}</p>
            <p class="mt-1.5 text-2xl font-bold text-gray-900 dark:text-white">{{ $value }}</p>
            @isset($sub)
                <p class="mt-1 text-xs {{ str_starts_with($sub, '-') ? 'text-rose-500' : 'text-emerald-600 dark:text-emerald-400' }}">{{ $sub }}</p>
            @endisset
        </div>
        <div class="{{ $c }} rounded-lg p-2.5">
            <i data-lucide="{{ $icon }}" class="w-5 h-5"></i>
        </div>
    </div>
</div>
