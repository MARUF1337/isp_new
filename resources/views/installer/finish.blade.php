@extends('layouts.installer')

@section('title', 'Installation Complete')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="text-center mb-8">
        <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
            <i data-lucide="check" class="w-8 h-8 text-green-600 dark:text-green-400"></i>
        </div>
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Installation Complete!</h1>
        <p class="text-gray-500 dark:text-gray-400 mt-2">MINJU ISP BILLING is ready for production use.</p>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-8">
        <div class="space-y-4 mb-6">
            <div class="flex items-start gap-3">
                <i data-lucide="check-circle" class="w-5 h-5 text-green-600 dark:text-green-400 mt-0.5"></i>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Database Migrated</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">All tables and indexes were created successfully.</p>
                </div>
            </div>

            <div class="flex items-start gap-3">
                <i data-lucide="check-circle" class="w-5 h-5 text-green-600 dark:text-green-400 mt-0.5"></i>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Admin Account Created</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">You can now sign in using the administrator email and password you configured.</p>
                </div>
            </div>

            <div class="flex items-start gap-3">
                <i data-lucide="clock" class="w-5 h-5 text-primary-600 mt-0.5"></i>
                <div>
                    <h3 class="font-semibold text-gray-900 dark:text-white">Setup cPanel Cron Job</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Add this cron job via cPanel &rarr; Cron Jobs (run every 5 minutes):</p>
                    <code class="block mt-2 p-3 bg-gray-100 dark:bg-gray-700 rounded text-xs font-mono select-all text-gray-800 dark:text-gray-200">
                        * * * * * cd {{ base_path() }} && php artisan schedule:run >> /dev/null 2>&1
                    </code>
                </div>
            </div>
        </div>

        <a href="{{ route('login') }}"
            class="block w-full py-3 px-6 bg-primary-600 text-white rounded-lg font-semibold text-center hover:bg-primary-700 transition-colors">
            Go to Admin Login
        </a>
    </div>
</div>
@endsection