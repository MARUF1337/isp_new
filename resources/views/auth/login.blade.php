<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Sign In') }} - {{ config('app.name', 'MINJU ISP BILLING') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest" defer></script>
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
                            400: '#e879f9', 500: '#d946ef', 600: '#c026d3',
                        },
                    },
                },
            },
        }
    </script>
    <script>
        // Theme bootstrap (runs before paint to avoid flash of wrong theme)
        try {
            var savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.classList.toggle('dark', savedTheme === 'dark');
        } catch (e) {}
    </script>

    <style>
        /* Digital Network Theme */
        body {
            background-color: #0f172a;
            background-image: 
                radial-gradient(circle at 20% 30%, rgba(14, 165, 233, 0.15), transparent),
                radial-gradient(circle at 80% 70%, rgba(99, 102, 241, 0.15), transparent);
            background-attachment: fixed;
            min-height: 100vh;
        }

        /* Animated Glowing Pulse Overlay */
        .network-pulse {
            position: absolute;
            inset: 0;
            background: linear-gradient(45deg, rgba(14, 165, 233, 0.03) 0%, transparent 50%);
            animation: pulseBg 8s ease-in-out infinite;
            pointer-events: none;
        }

        @keyframes pulseBg {
            0%, 100% { opacity: 0.5; transform: scale(1); }
            50% { opacity: 0.8; transform: scale(1.05); }
        }

        /* Modern Glass Card */
        .glass-card {
            background: rgba(15, 23, 42, 0.75);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.12);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7);
        }

        /* Subtle Animation for Card */
        .fade-in { animation: fadeIn 1s ease-out; }
        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
    </style>
</head>

<body class="relative min-h-screen text-gray-100 antialiased">
    <!-- Network Animation Background -->
    <div class="network-pulse"></div>
    
    <main class="relative z-10 mx-auto flex min-h-screen w-full max-w-md flex-col justify-center px-4 fade-in">
        <!-- Centered Login Card -->
        <section class="w-full">
            <div class="glass-card relative overflow-hidden rounded-3xl p-8 sm:p-10 {{ $errors->any() ? 'shake' : '' }}">
                <!-- Top Accent -->
                <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-cyan-500 to-indigo-500"></div>
                        <!-- Logo/Title Centered -->
                        <div class="mb-7 flex flex-col items-center text-center">
                            <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-primary-500 to-primary-700 shadow-lg shadow-primary-500/30 mb-4">
                                <i data-lucide="wifi" class="h-8 w-8 text-white"></i>
                            </div>
                            <h1 class="text-2xl font-bold tracking-tight text-white">{{ config('app.name', 'MINJU ISP BILLING') }}</h1>
                            <p class="text-sm text-gray-400 mt-1">Admin Management Panel</p>
                        </div>

                        <div class="mb-7 text-center">
                            <h2 class="text-xl font-semibold text-white">{{ __('Welcome Back') }}</h2>
                            <p class="mt-1.5 text-sm text-gray-400">{{ __('Sign in to your admin panel') }}</p>
                        </div>

                        @if (session('success'))
                            <div class="mb-5 flex items-start gap-2.5 rounded-xl border border-green-200 bg-green-50 p-3.5 text-sm text-green-800 dark:border-green-800/60 dark:bg-green-900/25 dark:text-green-300" role="status">
                                <i data-lucide="check-circle" class="mt-0.5 h-4 w-4 flex-shrink-0"></i>
                                <span>{{ session('success') }}</span>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('login.attempt') }}" id="loginForm" class="space-y-5">
                            @csrf

                            <!-- Email -->
                            <div>
                                <label for="email" class="mb-1.5 block text-sm font-medium text-gray-300">
                                    {{ __('Email Address') }}
                                </label>
                                <div class="group relative">
                                    <i data-lucide="mail" class="pointer-events-none absolute left-4 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-gray-400 transition-colors group-focus-within:text-primary-500"></i>
                                    <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                                        autocomplete="email" placeholder="admin@example.com"
                                        class="block w-full rounded-xl border py-3 pl-11 pr-4 text-sm text-white shadow-sm outline-none transition placeholder:text-gray-500 focus:ring-4 border-gray-700 bg-gray-800/80 focus:border-primary-400 focus:bg-gray-800 focus:ring-primary-400/20">
                                </div>
                                @error('email')
                                    <p class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-red-400" role="alert">
                                        <i data-lucide="alert-circle" class="h-3.5 w-3.5 flex-shrink-0"></i>{{ $message }}
                                    </p>
                                @enderror
                            </div>

                            <!-- Password -->
                            <div>
                                <label for="password" class="mb-1.5 block text-sm font-medium text-gray-300">
                                    {{ __('Password') }}
                                </label>
                                <div class="group relative">
                                    <i data-lucide="lock" class="pointer-events-none absolute left-4 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-gray-400 transition-colors group-focus-within:text-primary-500"></i>
                                    <input type="password" name="password" id="password" required
                                        autocomplete="current-password" placeholder="••••••••"
                                        class="block w-full rounded-xl border border-gray-700 bg-gray-800/80 py-3 pl-11 pr-12 text-sm text-white shadow-sm outline-none transition placeholder:text-gray-500 focus:border-primary-400 focus:bg-gray-800 focus:ring-4 focus:ring-primary-400/20">
                                    <button type="button" id="togglePassword" aria-label="Show password"
                                        class="absolute inset-y-0 right-0 flex items-center pr-4 text-gray-400 transition hover:text-primary-400">
                                        <i data-lucide="eye" class="h-[18px] w-[18px]" data-eye></i>
                                        <i data-lucide="eye-off" class="hidden h-[18px] w-[18px]" data-eye-off></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Remember me -->
                            <label class="flex cursor-pointer select-none items-center gap-2.5">
                                <input type="checkbox" name="remember" class="switch-input peer sr-only">
                                <span class="switch" aria-hidden="true"></span>
                                <span class="text-sm text-gray-300">{{ __('Remember me') }}</span>
                            </label>

                            <!-- Submit -->
                            <button type="submit" id="submitBtn"
                                class="btn-shine group relative flex w-full items-center justify-center gap-2 overflow-hidden rounded-xl bg-gradient-to-r from-primary-500 to-primary-600 px-6 py-3.5 text-sm font-semibold text-white shadow-lg shadow-primary-500/30 transition hover:-translate-y-0.5 hover:from-primary-600 hover:to-primary-700 hover:shadow-xl hover:shadow-primary-500/40 focus:outline-none focus:ring-4 focus:ring-primary-500/25 active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-75">
                                <span id="btnLabel" class="relative z-10">{{ __('Sign In') }}</span>
                                <i data-lucide="arrow-right" id="btnArrow" class="relative z-10 h-4 w-4 transition-transform group-hover:translate-x-1"></i>
                                <svg id="btnSpinner" class="relative z-10 hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"></circle>
                                    <path d="M4 12a8 8 0 0 1 8-8" stroke="currentColor" stroke-width="4" stroke-linecap="round"></path>
                                </svg>
                            </button>
                        </form>
                        <a class="block text-center mt-4 underline" href="{{ route('portal.show') }}">Customer Portal</a>

                        <p class="mt-7 flex items-center justify-center gap-1.5 text-center text-xs text-gray-400 dark:text-gray-500">
                            <i data-lucide="lock-keyhole" class="h-3.5 w-3.5"></i>
                            {{ __('Protected session · v1.0.0') }}
                        </p>
                    </div>
                </div>

                <p class="mt-6 text-center text-xs text-gray-400 dark:text-gray-500">
                    &copy; {{ date('Y') }} {{ config('app.name', 'MINJU ISP BILLING') }}. {{ __('All rights reserved') }}.
                </p>
            </section>
    </main>

    <script>
        // Render Lucide icons (deferred CDN may load after this inline script)
        function renderIcons() {
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }
        renderIcons();
        document.addEventListener('DOMContentLoaded', renderIcons);
        window.addEventListener('load', renderIcons);

        // Theme toggle
        var themeBtn = document.getElementById('themeBtn');
        if (themeBtn) {
            themeBtn.addEventListener('click', function () {
                var isDark = document.documentElement.classList.toggle('dark');
                try { localStorage.setItem('theme', isDark ? 'dark' : 'light'); } catch (e) {}
            });
        }

        // Password visibility toggle
        var pwd = document.getElementById('password');
        document.getElementById('togglePassword').addEventListener('click', function () {
            var show = pwd.type === 'password';
            pwd.type = show ? 'text' : 'password';
            this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            var eye = this.querySelector('[data-eye]');
            var eyeOff = this.querySelector('[data-eye-off]');
            if (eye && eyeOff) {
                eye.classList.toggle('hidden', show);
                eyeOff.classList.toggle('hidden', !show);
            }
        });

        // Submit loading state
        document.getElementById('loginForm').addEventListener('submit', function () {
            var btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
            document.getElementById('btnLabel').textContent = '{{ __('Signing in') }}…';
            document.getElementById('btnArrow').classList.add('hidden');
            document.getElementById('btnSpinner').classList.remove('hidden');
        });
    </script>
</body>
</html>
