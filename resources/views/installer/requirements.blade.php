@extends('layouts.installer')

@section('title', 'Requirements Check')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-6">
        <a href="{{ route('installer.welcome') }}" class="text-sm text-gray-500 hover:underline flex items-center gap-1">
            <i data-lucide="arrow-left" class="w-4 h-4"></i> Back
        </a>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white mt-2">System Requirements</h1>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="p-6 border-b border-gray-200 dark:border-gray-700">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">PHP Extensions & Configuration</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                All checks must pass for a successful installation.
            </p>
        </div>

        <div class="divide-y divide-gray-200 dark:divide-gray-700">
            @foreach($checks as $name => $passed)
                <div class="p-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center
                            {{ $passed ? 'bg-green-100 dark:bg-green-900/30' : 'bg-red-100 dark:bg-red-900/30' }}">
                            <i data-lucide="{{ $passed ? 'check' : 'x' }}" class="w-5 h-5 {{ $passed ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}"></i>
                        </div>
                        <span class="font-medium text-gray-900 dark:text-white">{{ $name }}</span>
                    </div>
                    <span class="text-sm {{ $passed ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }} font-medium">
                        {{ $passed ? 'OK' : 'MISSING' }}
                    </span>
                </div>
            @endforeach
        </div>

        <div class="p-6 bg-gray-50 dark:bg-gray-700/50">
            @if($allPass)
                <a href="{{ route('installer.database') }}"
                    class="block w-full py-3 px-6 bg-primary-600 text-white rounded-lg font-semibold text-center hover:bg-primary-700 transition-colors">
                    All Checks Passed — Continue to Database Setup
                </a>
            @else
                <div class="text-center text-red-600 dark:text-red-400">
                    <i data-lucide="alert-triangle" class="w-6 h-6 mx-auto mb-2"></i>
                    <p class="font-medium">Some requirements are not met.</p>
                    <p class="text-sm mt-1">Please enable missing extensions via cPanel → Select PHP Version or contact your hosting provider.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection