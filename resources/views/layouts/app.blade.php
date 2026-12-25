<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ session('theme', 'light') === 'dark' ? 'dark' : '' }}">
<head>
    <meta charset="utf-8">
    <style>[x-cloak] { display: none !important; }</style>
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

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        // Theme bootstrap (runs before paint to avoid flash of wrong theme)
        try {
            var savedTheme = localStorage.getItem('theme') || '{{ session('theme', 'light') }}';
            document.documentElement.classList.toggle('dark', savedTheme === 'dark');
        } catch (e) {}
    </script>
    @stack('styles')
</head>
<body class="font-sans antialiased bg-gray-50 dark:bg-gray-900 text-gray-900 dark:text-gray-100 min-h-screen" x-data="app">

    <!-- Sidebar -->
    <aside id="sidebar"
        class="fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 border-r border-slate-800 transform transition-transform duration-300 ease-in-out lg:translate-x-0"
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        aria-label="Main navigation">
        
        <div class="flex flex-col h-full">
            <!-- Logo -->
            <div class="flex items-center justify-between h-16 px-4 border-b border-gray-200 dark:border-gray-700">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-primary-600 flex items-center justify-center">
                        <i data-lucide="wifi" class="w-5 h-5 text-white"></i>
                    </div>
                    <span class="font-bold text-xl text-gray-900 dark:text-white">MINJU</span>
                </a>
                <button @click="sidebarOpen = false" class="lg:hidden p-2 rounded-md hover:bg-gray-100 dark:hover:bg-gray-700" aria-label="Close sidebar">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Logo & Profile Header -->
            <div class="p-4 border-b border-slate-800 flex flex-col items-center text-center bg-slate-900/40">
                <div class="mb-3 font-extrabold text-lg text-cyan-400 tracking-wider">MINJU ONLINE</div>
                <div class="w-12 h-12 rounded-full bg-slate-800 flex items-center justify-center text-slate-200 font-bold mb-1 border border-slate-700">
                    {{ mb_substr(auth()->user()->name ?? 'A', 0, 1) }}
                </div>
                <div class="text-sm font-semibold text-white">{{ auth()->user()->name ?? 'Minju Online' }}</div>
                <div class="text-xs text-slate-400 capitalize">Admin</div>
            </div>

            <!-- Navigation -->
            @php
                $R = fn (string $name, $params = []) => route($name, $params);
                $C = fn (?string $status = null, array $extra = []) => $R('admin.customers.index', array_filter(array_merge(['status' => $status], $extra)));

                $sidebar = [
                    [
                        'label' => 'Navigation',
                        'items' => [
                            ['title' => 'Dashboard', 'icon' => 'layout-dashboard', 'href' => $R('admin.dashboard')],
                            ['title' => 'Billing', 'icon' => 'credit-card', 'children' => [
                                ['title' => 'All Accounts', 'href' => $C()],
                                ['title' => 'Active Accounts', 'href' => $C('active')],
                                ['title' => 'Todays Client', 'href' => $R('admin.customers.index', ['filter' => 'today'])],
                                ['title' => 'Expire In 3 Days', 'href' => $R('admin.customers.index', ['filter' => 'expire-3'])],
                                ['title' => 'Expire In 7 Days', 'href' => $R('admin.customers.index', ['filter' => 'expire-7'])],
                                ['title' => 'Expired Accounts', 'href' => $C('expired')],
                                ['title' => 'Pending Accounts', 'href' => $C('pending')],
                                ['title' => 'Suspend Accounts', 'href' => $C('suspended')],
                                ['title' => 'Left Accounts', 'href' => $C('left')],
                            ]],
                            ['title' => 'Reports', 'icon' => 'file-text', 'children' => [
                                ['title' => 'POP Wise Clients', 'href' => $R('admin.reports.pop-clients')],
                                ['title' => 'Sub Zone Wise Clients', 'href' => $R('admin.reports.subzone-clients')],
                                ['title' => 'Server Wise Online', 'href' => $R('admin.reports.server-online')],
                                ['title' => 'Online Transactions', 'href' => $R('admin.reports.collection')],
                                ['title' => 'Merchant Payments', 'href' => $R('admin.reports.merchant-payments')],
                                ['title' => 'Merchant Monthly Report', 'href' => $R('admin.reports.monthisesales')],
                                ['title' => 'MonthWise Sales', 'href' => $R('admin.reports.month-sales')],
                                ['title' => 'ServerWise Sales', 'href' => $R('admin.reports.server-wise-sales')],
                                ['title' => 'POP Sales', 'href' => $R('admin.reports.pop-sales')],
                                ['title' => 'Recharge History', 'href' => $R('admin.reports.recharge-history')],
                                ['title' => 'Activity Logs', 'href' => $R('admin.sync-logs.index'), 'icon' => 'shield-check'],
                                ['title' => 'Invoices', 'href' => $R('admin.invoices.index')],
                                ['title' => 'Monthly Active Users', 'href' => $R('admin.reports.active-users')],
                            ]],
                            ['title' => 'Analytics', 'icon' => 'bar-chart-3', 'children' => [
                                ['title' => 'Laser Analytics', 'href' => $R('admin.reports.revenue')],
                                ['title' => 'Sales Analytics', 'href' => $R('admin.reports.package-sales')],
                            ]],
                            ['title' => 'SMS & Call', 'icon' => 'message-square', 'badge' => ['text' => 'New', 'class' => 'bg-red-500 text-white'], 'children' => [
                                ['title' => 'SMS History', 'href' => '#'],
                                ['title' => 'WhatsApp History', 'href' => '#'],
                                ['title' => 'SMS Recharge History', 'href' => '#'],
                                ['title' => 'SMS Recharge', 'href' => '#'],
                            ]],
                            ['title' => 'Self Recharge', 'icon' => 'smartphone', 'href' => '#'],
                        ],
                    ],
                    [
                        'label' => 'Client',
                        'items' => [
                            ['title' => 'Client', 'icon' => 'users', 'children' => [
                                ['title' => 'Create New', 'href' => $R('admin.customers.create')],
                                ['title' => 'Create Only', 'href' => $R('admin.customers.create', ['mode' => 'only'])],
                                ['title' => 'General Renew', 'href' => $R('admin.customers.index', ['action' => 'general-renew'])],
                                ['title' => 'View Information', 'href' => $R('admin.customers.index', ['action' => 'view'])],
                                ['title' => 'Client Search', 'href' => $R('admin.customers.index', ['action' => 'search'])],
                                ['title' => 'Plan Migration', 'href' => $R('admin.customers.index', ['action' => 'migration'])],
                                ['title' => 'Special Renew', 'href' => $R('admin.customers.index', ['action' => 'special-renew'])],
                                ['title' => 'Client Date Extend', 'href' => $R('admin.customers.index', ['action' => 'extend'])],
                                ['title' => 'Online Renew', 'href' => $R('admin.customers.index', ['action' => 'online-renew'])],
                            ]],
                            ['title' => 'PPPoE', 'icon' => 'target', 'children' => [
                                ['title' => 'All Users', 'href' => $C()],
                                ['title' => 'Active Users', 'href' => $C('active')],
                                ['title' => 'Online Users', 'href' => $C('online')],
                                ['title' => 'Offline Users', 'href' => $C('offline')],
                                ['title' => 'Sharing Users', 'href' => $R('admin.customers.index', ['filter' => 'sharing'])],
                                ['title' => 'User Traffic', 'href' => $R('admin.routers.index')],
                            ]],
                            ['title' => 'Hotspot', 'icon' => 'wifi', 'children' => [
                                ['title' => 'All Users', 'href' => $R('admin.customers.index', ['type' => 'hotspot'])],
                                ['title' => 'Active Users', 'href' => $R('admin.customers.index', ['type' => 'hotspot', 'status' => 'active'])],
                                ['title' => 'Online Users', 'href' => $R('admin.customers.index', ['type' => 'hotspot', 'status' => 'online'])],
                                ['title' => 'Offline Users', 'href' => $R('admin.customers.index', ['type' => 'hotspot', 'status' => 'offline'])],
                                ['title' => 'Log', 'href' => '#'],
                                ['title' => 'Mac Log', 'href' => '#'],
                            ]],
                        ],
                    ],
                    [
                        'label' => 'Card',
                        'items' => [
                            ['title' => 'Card', 'icon' => 'credit-card', 'children' => [
                                ['title' => 'Card Search', 'href' => '#'],
                                ['title' => 'Card Generator', 'href' => '#'],
                                ['title' => 'Card Generate Excel', 'href' => '#'],
                                ['title' => 'Card Print', 'href' => '#'],
                                ['title' => 'Card List', 'href' => '#'],
                                ['title' => 'Card Report All', 'href' => '#'],
                                ['title' => 'Card Report By Date', 'href' => '#'],
                                ['title' => 'Card Lot Manager', 'href' => '#'],
                                ['title' => 'Card Transfer', 'href' => '#'],
                            ]],
                        ],
                    ],
                    [
                        'label' => 'Others',
                        'items' => [
                            ['title' => 'Ticketing', 'icon' => 'mail', 'children' => [
                                ['title' => 'All Tickets', 'href' => '#', 'badge' => ['text' => 'New', 'class' => 'bg-indigo-500 text-white']],
                                ['title' => 'My Assign Tickets', 'href' => '#', 'badge' => ['text' => 'New', 'class' => 'bg-indigo-500 text-white']],
                                ['title' => 'Open Tickets', 'href' => '#', 'badge' => ['text' => 'New', 'class' => 'bg-indigo-500 text-white']],
                                ['title' => 'Old Tickets', 'href' => '#', 'badge' => ['text' => 'Old', 'class' => 'bg-slate-200 text-slate-900']],
                            ]],
                            ['title' => 'Network Diagram', 'icon' => 'git-merge', 'href' => '#'],
                            ['title' => 'My Package Plan', 'icon' => 'package', 'href' => $R('admin.packages.index')],
                            ['title' => 'Traffic Monitor', 'icon' => 'activity', 'href' => '#'],
                            ['title' => 'Server Watcher', 'icon' => 'monitor-dot', 'href' => '#'],
                        ],
                    ],
                    [
                        'label' => 'Configuration',
                        'items' => [
                            ...((auth()->user()?->hasAnyRole(['admin', 'super-admin'])) ? [['title' => 'Manage Users', 'icon' => 'user-cog', 'href' => $R('admin.users.index')]] : []),
                            ['title' => 'Config', 'icon' => 'settings', 'children' => [
                                ['title' => 'Mikrotik', 'href' => $R('admin.routers.index')],
                                ['title' => 'Package Plan', 'href' => $R('admin.packages.index')],
                                ['title' => 'Zone', 'href' => $R('admin.zones.index')],
                                ['title' => 'Sub Zone', 'href' => $R('admin.subzones.index')],
                                ['title' => 'Import Client', 'href' => $R('admin.customers.index', ['action' => 'import'])],
                                ['title' => 'Server OLT', 'href' => $R('admin.olt.index')],
                                ['title' => 'Setup Settings', 'href' => $R('admin.settings.setup')],
                                ['title' => 'FTP / TV Links', 'href' => $R('admin.settings.index', ['group' => 'media'])],
                                ['title' => 'Notifications', 'href' => $R('admin.notifications.index')],
                            ]],
                            ['title' => 'Instant Pay', 'icon' => 'shopping-cart', 'href' => $R('admin.gateways.index')],
                        ],
                    ],
                ];
            @endphp

            <nav class="flex-1 overflow-y-auto py-2 sidebar-scroll" aria-label="Main menu">
                @foreach ($sidebar as $group)
                    <div class="mb-1">
                        <div class="px-5 py-2 text-[11px] font-bold uppercase tracking-widest text-slate-500">
                            {{ $group['label'] }}
                        </div>
                        <div class="space-y-0.5 px-3">
                            @foreach ($group['items'] as $item)
                                @php
                                    $children = $item['children'] ?? [];
                                    $childActive = collect($children)->contains(fn ($c) => request()->is(rtrim($c['href'], '?') . '/*'));
                                    $parentActive = $childActive || (request()->is(rtrim($item['href'] ?? '#', '?') . '/*') && $item['href'] !== '#');
                                @endphp

                                @if (count($children))
                                    <div x-data="{ open: {{ $childActive ? 'true' : 'false' }} }">
                                        <button type="button" @click="open = !open"
                                            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors {{ $parentActive ? 'bg-cyan-500/15 text-cyan-400 border border-cyan-500/30' : 'text-slate-300 hover:bg-slate-800/60' }}">
                                            <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5 flex-shrink-0"></i>
                                            <span class="flex-1 text-left">{{ $item['title'] }}</span>
                                            @if (! empty($item['badge']))
                                                <span class="px-1.5 py-0.5 text-[10px] font-bold {{ $item['badge']['class'] }} rounded">{{ $item['badge']['text'] }}</span>
                                            @endif
                                            <i data-lucide="chevron-down" class="w-4 h-4 text-slate-500 transition-transform" :class="open ? 'rotate-180' : ''"></i>
                                        </button>
                                        <div x-show="open" x-cloak class="mt-0.5 mb-1 ml-5 pl-3 border-l border-slate-800 space-y-0.5">
                                            @foreach ($children as $child)
                                                <a href="{{ $child['href'] }}"
                                                    class="flex items-center gap-2 px-3 py-2 rounded-lg text-[13px] transition-colors {{ request()->is(rtrim($child['href'], '?') . '/*') ? 'text-cyan-400 bg-cyan-500/10' : 'text-slate-400 hover:text-cyan-400 hover:bg-slate-800/50' }}">
                                                    @if (! empty($child['icon']))
                                                        <i data-lucide="{{ $child['icon'] }}" class="w-4 h-4"></i>
                                                    @endif
                                                    <span class="flex-1">{{ $child['title'] }}</span>
                                                    @if (! empty($child['badge']))
                                                        <span class="px-1.5 py-0.5 text-[10px] font-bold {{ $child['badge']['class'] }} rounded">{{ $child['badge']['text'] }}</span>
                                                    @endif
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @else
                                    <a href="{{ $item['href'] }}"
                                        class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-colors {{ request()->is(rtrim($item['href'], '?') . '/*') ? 'bg-cyan-500/15 text-cyan-400 border border-cyan-500/30' : 'text-slate-300 hover:bg-slate-800/60' }}">
                                        <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5 flex-shrink-0"></i>
                                        <span class="flex-1">{{ $item['title'] }}</span>
                                        @if (! empty($item['badge']))
                                            <span class="px-1.5 py-0.5 text-[10px] font-bold {{ $item['badge']['class'] }} rounded">{{ $item['badge']['text'] }}</span>
                                        @endif
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>
            <!-- Footer: Theme toggle + version -->
            <div class="p-4 border-t border-slate-800 bg-slate-900/40">
                <div class="flex items-center justify-between">
                    <button @click="toggleTheme" class="flex items-center gap-2 p-2 rounded-lg hover:bg-slate-800 text-sm text-slate-300" aria-label="Toggle theme">
                        <i data-lucide="sun" class="w-5 h-5 hidden dark:block"></i>
                        <i data-lucide="moon" class="w-5 h-5 dark:hidden"></i>
                        <span>Theme</span>
                    </button>
                    <span class="text-xs text-slate-500">v1.0.0</span>
                </div>
            </div>
        </div>
    </aside>

    <!-- Sidebar Overlay (mobile) -->
    <div id="sidebarOverlay"
        class="fixed inset-0 z-40 bg-black/50 lg:hidden"
        x-show="sidebarOpen"
        x-transition.opacity
        @click="sidebarOpen = false"
        aria-hidden="true"></div>

    <!-- Main Content -->
    <main id="main" class="lg:ml-64 min-h-screen transition-all duration-300">
        <!-- Top Bar -->
        <header class="sticky top-0 z-30 bg-white/80 dark:bg-gray-800/80 backdrop-blur-sm border-b border-gray-200 dark:border-gray-700">
            <div class="flex items-center justify-between h-16 px-4 lg:px-6">
                <div class="flex items-center gap-4">
                    <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700" aria-label="Open menu">
                        <i data-lucide="menu" class="w-6 h-6"></i>
                    </button>
                    
                    <!-- Breadcrumbs -->
                    <nav class="hidden md:flex items-center gap-2 text-sm" aria-label="Breadcrumb">
                        <a href="{{ route('admin.dashboard') }}" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                            <i data-lucide="home" class="w-4 h-4"></i>
                        </a>
                        @if(!request()->routeIs('admin.dashboard'))
                            <i data-lucide="chevron-right" class="w-4 h-4 text-gray-400"></i>
                            <span class="text-gray-900 dark:text-white capitalize">{{ str_replace('.', ' ', request()->route()->getName()) }}</span>
                        @endif
                    </nav>
                </div>

                <div class="flex items-center gap-3">
                    <!-- Notifications -->
                    @php
                        $unread = auth()->check() && \Illuminate\Support\Facades\Schema::hasTable('notifications')
                            ? auth()->user()->unreadNotifications()
                            : null;
                    @endphp
                    <div class="relative">
                        <button @click="showNotifications = !showNotifications" class="relative p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700" aria-label="Notifications">
                            <i data-lucide="bell" class="w-5 h-5"></i>
                            <span class="absolute -top-1 -right-1 w-4 h-4 bg-red-500 text-white text-xs rounded-full flex items-center justify-center">{{ $unread?->count() ?? 0 }}</span>
                        </button>
                        
                        <div x-cloak x-show="showNotifications" @click.outside="showNotifications = false"
                            class="absolute right-0 mt-2 w-80 bg-white dark:bg-gray-800 rounded-lg shadow-lg border border-gray-200 dark:border-gray-700 py-2"
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="opacity-0 transform -translate-y-1"
                            x-transition:enter-end="opacity-100 transform translate-y-0"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            role="menu">
                            <div class="px-4 py-2 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                                <h3 class="font-semibold">Notifications</h3>
                                <button @click="markAllRead" class="text-xs text-primary-600 hover:underline">Mark all read</button>
                            </div>
                            <div class="max-h-96 overflow-y-auto">
                                @foreach($unread?->limit(10)->get() ?? [] as $notif)
                                    <a href="#" class="block px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-700">
                                        <p class="text-sm font-medium">{{ $notif->data['title'] ?? 'Notification' }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $notif->data['message'] ?? '' }}</p>
                                        <span class="text-xs text-gray-400">{{ $notif->created_at->diffForHumans() }}</span>
                                    </a>
                                @endforeach
                                <a href="#" class="block px-4 py-2 text-center text-primary-600 hover:underline text-sm">View all</a>
                            </div>
                        </div>
                    </div>

                    <!-- User Menu -->
                    <div class="relative">
                        <button @click="showUserMenu = !showUserMenu" class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700" aria-label="User menu">
                            <div class="w-8 h-8 rounded-full bg-primary-100 dark:bg-primary-900 flex items-center justify-center">
                                <span class="text-primary-700 dark:text-primary-300 font-medium text-sm">{{ mb_substr(auth()->user()->name ?? 'A', 0, 1) }}</span>
                            </div>
                            <span class="hidden md:block text-sm font-medium">{{ auth()->user()->name ?? '' }}</span>
                            <i data-lucide="chevron-down" class="w-4 h-4 hidden md:block"></i>
                        </button>

                        <div x-cloak x-show="showUserMenu" @click.outside="showUserMenu = false"
                            class="absolute right-0 mt-2 w-48 bg-white dark:bg-gray-800 rounded-lg shadow-lg border border-gray-200 dark:border-gray-700 py-1"
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="opacity-0 transform -translate-y-1"
                            x-transition:enter-end="opacity-100 transform translate-y-0"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            role="menu">
                            <a href="#" class="block px-4 py-2 text-sm hover:bg-gray-100 dark:hover:bg-gray-700"><i data-lucide="user" class="w-4 h-4 inline mr-2"></i>Profile</a>
                            <a href="#" class="block px-4 py-2 text-sm hover:bg-gray-100 dark:hover:bg-gray-700"><i data-lucide="settings" class="w-4 h-4 inline mr-2"></i>Settings</a>
                            <hr class="my-1 border-gray-200 dark:border-gray-700">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-100 dark:hover:bg-gray-700"><i data-lucide="log-out" class="w-4 h-4 inline mr-2"></i>Logout</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <div class="p-4 lg:p-6">
            @if(session('success'))
                <div x-data="{ show: true }" x-show="show" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                    class="mb-4 flex items-center gap-3 p-4 bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 rounded-lg" role="alert">
                    <i data-lucide="check-circle" class="w-5 h-5 text-green-600 dark:text-green-400 flex-shrink-0"></i>
                    <p class="text-green-800 dark:text-green-200">{{ session('success') }}</p>
                    <button @click="show = false" class="ml-auto p-1 hover:bg-green-100 dark:hover:bg-green-800 rounded"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
            @endif

            @if(session('error'))
                <div x-data="{ show: true }" x-show="show" x-transition:leave="transition ease-in duration-200"
                    class="mb-4 flex items-center gap-3 p-4 bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 rounded-lg" role="alert">
                    <i data-lucide="alert-circle" class="w-5 h-5 text-red-600 dark:text-red-400 flex-shrink-0"></i>
                    <p class="text-red-800 dark:text-red-200">{{ session('error') }}</p>
                    <button @click="show = false" class="ml-auto p-1 hover:bg-red-100 dark:hover:bg-red-800 rounded"><i data-lucide="x" class="w-4 h-4"></i></button>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 p-4 bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 rounded-lg" role="alert">
                    <div class="flex items-center gap-2 mb-2">
                        <i data-lucide="alert-triangle" class="w-5 h-5 text-red-600 dark:text-red-400"></i>
                        <h3 class="text-red-800 dark:text-red-200 font-semibold">Please fix the following errors:</h3>
                    </div>
                    <ul class="list-disc pl-5 text-red-700 dark:text-red-300 space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <!-- Alpine.js Data -->
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('app', () => ({
                sidebarOpen: false,
                sidebarCollapsed: false,
                showNotifications: false,
                showUserMenu: false,
                
                init() {
                    // Theme is applied in <head> before paint; just refresh icons
                    this.$nextTick(() => {
                        if (window.lucide) window.lucide.createIcons();
                    });
                },
                
                toggleTheme() {
                    const isDark = document.documentElement.classList.toggle('dark');
                    const next = isDark ? 'dark' : 'light';
                    localStorage.setItem('theme', next);
                    
                    // Persist to server
                    fetch('{{ route("admin.settings.save") }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: JSON.stringify({ theme: next })
                    });
                },
                
                markAllRead() {
                    fetch('{{ route("admin.notifications.read-all") }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
                    });
                    this.showNotifications = false;
                }
            }));
        });
    </script>

    <!-- Toast -->
    <div id="minju-toast" x-data="{ show: false, text: '', ok: true }" x-cloak x-show="show" x-transition
        class="fixed bottom-6 right-6 z-[90] max-w-sm px-5 py-3.5 rounded-xl shadow-2xl text-sm font-medium border"
        :class="ok ? 'bg-emerald-600 border-emerald-500 text-white' : 'bg-rose-600 border-rose-500 text-white'">
        <span x-text="text"></span>
    </div>

    @stack('scripts')
    <script>
        // Initialize Lucide icons (also after Livewire/Alpine DOM updates)
        function initLucideIcons() {
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }
        }
        document.addEventListener('DOMContentLoaded', initLucideIcons);
        window.addEventListener('load', initLucideIcons);
        document.addEventListener('livewire:navigated', initLucideIcons);
    </script>
</body>
</html>
