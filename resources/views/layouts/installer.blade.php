<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ session('theme', 'light') === 'dark' ? 'dark' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'MINJU ISP BILLING') }} - @yield('title')</title>

    <!-- Fonts: Inter + Bengali (Hind Siliguri) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest" defer></script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Tailwind CSS (via CDN for development; compile with Vite for production) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                        bn: ['Hind Siliguri', 'Inter', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        primary: {
                            50: '#f0f9ff', 100: '#e0f2fe', 200: '#bae6fd', 300: '#7dd3fc',
                            400: '#38bdf8', 500: '#0ea5e9', 600: '#0284c7', 700: '#0369a1',
                            800: '#075985', 900: '#0c4a6e', 950: '#082f49',
                        },
                        accent: {
                            50: '#fdf4ff', 100: '#fae8ff', 200: '#f5d0fe', 300: '#f0abfc',
                            400: '#e879f9', 500: '#d946ef', 600: '#c026d3', 700: '#a21caf',
                            800: '#86198f', 900: '#701a75', 950: '#4a044e',
                        },
                    },
                },
            },
        }
    </script>

    <style>
        [x-cloak] { display: none !important; }
    </style>
    @stack('styles')
</head>
<body class="font-sans antialiased bg-gradient-to-br from-slate-50 via-sky-50 to-indigo-50 dark:from-gray-950 dark:via-gray-900 dark:to-gray-950 text-gray-900 dark:text-gray-100 min-h-screen" x-data="{ dark: document.documentElement.classList.contains('dark') }">

    <!-- Installer Top Bar -->
    <header class="sticky top-0 z-40 border-b border-gray-200/70 dark:border-gray-800 bg-white/80 dark:bg-gray-900/80 backdrop-blur">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-primary-600 flex items-center justify-center shadow-sm">
                    <i data-lucide="wifi" class="w-5 h-5 text-white"></i>
                </div>
                <div>
                    <p class="font-bold leading-tight">MINJU ISP BILLING</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 leading-tight">Installation Wizard</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span class="hidden sm:inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700 bg-emerald-50 dark:bg-emerald-900/30 dark:text-emerald-300 px-2.5 py-1 rounded-full">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> cPanel Shared Hosting Ready
                </span>
                <button type="button" @click="dark = !dark; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
                    class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800" aria-label="Toggle theme">
                    <i data-lucide="sun" class="w-5 h-5" x-show="!dark"></i>
                    <i data-lucide="moon" class="w-5 h-5" x-show="dark" x-cloak></i>
                </button>
            </div>
        </div>
    </header>

    <!-- Step Indicator -->
    <div class="max-w-5xl mx-auto px-4 sm:px-6 pt-6">
        @php($installerSteps = ['welcome' => 'Welcome', 'requirements' => 'Requirements', 'database' => 'Database', 'admin' => 'Admin Account', 'finish' => 'Finish'])
        @php($currentStep = trim(str_replace('install', '', str_replace('/', ' ', request()->path()))) ?: 'welcome')
        @php($currentStep = in_array($currentStep, array_keys($installerSteps)) ? $currentStep : 'welcome')
        <ol class="flex items-center text-xs sm:text-sm overflow-x-auto">
            @foreach($installerSteps as $key => $label)
                @php($stepIndex = array_search($key, array_keys($installerSteps)))
                @php($currentIndex = array_search($currentStep, array_keys($installerSteps)))
                @php($done = $stepIndex < $currentIndex)
                @php($active = $stepIndex === $currentIndex)
                <li class="flex items-center">
                    <div class="flex items-center gap-2 whitespace-nowrap">
                        <span class="w-7 h-7 rounded-full flex items-center justify-center font-semibold text-xs
                            {{ $active ? 'bg-primary-600 text-white ring-4 ring-primary-100 dark:ring-primary-900' : ($done ? 'bg-emerald-500 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-500 dark:text-gray-400') }}">
                            @if($done)<i data-lucide="check" class="w-4 h-4"></i>@else{{ $stepIndex + 1 }}@endif
                        </span>
                        <span class="{{ $active ? 'font-semibold text-primary-700 dark:text-primary-300' : ($done ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500 dark:text-gray-400') }}">{{ $label }}</span>
                    </div>
                    @if(!$loop->last)
                        <div class="w-8 sm:w-14 h-0.5 mx-2 {{ $done ? 'bg-emerald-500' : 'bg-gray-200 dark:bg-gray-700' }}"></div>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>

    <!-- Page Content -->
    <main class="max-w-5xl mx-auto px-4 sm:px-6 py-8">
        @if(session('success'))
            <div class="mb-6 rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-900/30 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300 flex items-start gap-2">
                <i data-lucide="check-circle-2" class="w-5 h-5 shrink-0"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="mb-6 rounded-xl border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/30 px-4 py-3 text-sm text-red-700 dark:text-red-300 flex items-start gap-2">
                <i data-lucide="alert-triangle" class="w-5 h-5 shrink-0"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-900/30 px-4 py-3 text-sm text-red-700 dark:text-red-300">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="max-w-5xl mx-auto px-4 sm:px-6 pb-8 text-center text-xs text-gray-400 dark:text-gray-500">
        MINJU ISP BILLING &mdash; Laravel &middot; Livewire &middot; Alpine.js &middot; Tailwind CSS &middot; MikroTik API
    </footer>

    <script>
        // Initialize Lucide icons after load
        function refreshIcons() { if (window.lucide) { window.lucide.createIcons(); } }
        document.addEventListener('DOMContentLoaded', refreshIcons);
        window.addEventListener('load', refreshIcons);
    </script>
    @stack('scripts')
</body>
</html>
