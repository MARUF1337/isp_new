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
            theme: { extend: { colors: { primary: { 500: '#0ea5e9', 600: '#0284c7', 700: '#0369a1', } } } }
        }
    </script>
</head>
<body class="min-h-screen bg-gradient-to-br from-primary-900 via-primary-800 to-primary-600 font-sans antialiased flex items-center justify-center p-4">
    <div class="w-full max-w-5xl grid lg:grid-cols-2 gap-8 items-center">
        <!-- Left: Branding -->
        <div class="hidden lg:block text-white">
            <div class="flex items-center gap-3 mb-8">
                <div class="w-14 h-14 rounded-2xl bg-white/10 backdrop-blur flex items-center justify-center">
                    <i data-lucide="wifi" class="w-8 h-8"></i>
                </div>
                <div>
                    <h1 class="text-2xl font-bold">MINJU ISP BILLING</h1>
                    <p class="text-primary-200 text-sm">Complete ISP Management Solution</p>
                </div>
            </div>

            <ul class="space-y-4 text-primary-100">
                <li class="flex items-center gap-3"><i data-lucide="check-circle" class="w-5 h-5"></i> Direct MikroTik API billing (no RADIUS)</li>
                <li class="flex items-center gap-3"><i data-lucide="check-circle" class="w-5 h-5"></i> Multi-router & zone management</li>
                <li class="flex items-center gap-3"><i data-lucide="check-circle" class="w-5 h-5"></i> Automatic provisioning & expiration</li>
                <li class="flex items-center gap-3"><i data-lucide="check-circle" class="w-5 h-5"></i> Invoices, receipts & payment gateways</li>
                <li class="flex items-center gap-3"><i data-lucide="check-circle" class="w-5 h-5"></i> Runs on cPanel shared hosting</li>
            </ul>
        </div>

        <!-- Right: Login Form -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl p-8">
            <div class="text-center mb-8">
                <div class="w-14 h-14 mx-auto mb-4 rounded-2xl bg-primary-600 flex items-center justify-center lg:hidden">
                    <i data-lucide="wifi" class="w-8 h-8 text-white"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white">{{ __('Welcome Back') }}</h2>
                <p class="text-gray-500 dark:text-gray-400 mt-1">{{ __('Sign in to your admin panel') }}</p>
            </div>

            @if(session('success'))
                <div class="mb-4 p-3 bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 rounded-lg text-green-800 dark:text-green-200 text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('Email Address') }}</label>
                    <div class="relative">
                        <i data-lucide="mail" class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus
                            class="w-full pl-10 pr-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    </div>
                    @error('email')
                        <p class="text-sm text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('Password') }}</label>
                    <div class="relative">
                        <i data-lucide="lock" class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="password" name="password" id="password" required
                            class="w-full pl-10 pr-4 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="remember" class="rounded border-gray-300 dark:border-gray-600 text-primary-600 focus:ring-primary-500">
                        <span class="text-sm text-gray-600 dark:text-gray-300">{{ __('Remember me') }}</span>
                    </label>
                </div>

                <button type="submit"
                    class="w-full py-3 px-6 bg-primary-600 text-white rounded-lg font-semibold hover:bg-primary-700 focus:ring-4 focus:ring-primary-200 dark:focus:ring-primary-900 transition-colors">
                    {{ __('Sign In') }}
                </button>
            </form>
        </div>
    </div>

    <script>if (typeof lucide !== 'undefined') lucide.createIcons();</script>
</body>
</html>