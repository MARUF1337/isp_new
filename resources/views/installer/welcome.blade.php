@extends('layouts.installer')

@section('title', 'Install MINJU ISP BILLING')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="text-center mb-8">
        <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-primary-600 flex items-center justify-center">
            <i data-lucide="wifi" class="w-8 h-8 text-white"></i>
        </div>
        <h1 class="text-3xl font-bold text-gray-900 dark:text-white">MINJU ISP BILLING</h1>
        <p class="text-gray-500 dark:text-gray-400 mt-2">Production-ready ISP billing & management software</p>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-8">
        <div class="mb-6">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white mb-2">Welcome to the Installation Wizard</h2>
            <p class="text-gray-600 dark:text-gray-300">
                This wizard will guide you through setting up MINJU ISP BILLING on your cPanel shared hosting.
                The process takes about 2-3 minutes and requires no SSH access.
            </p>
        </div>

        <!-- Steps indicator -->
        <div class="flex items-center justify-between mb-8">
            @php $steps = ['Requirements', 'Database', 'Admin', 'Finish']; @endphp
            @foreach($steps as $index => $step)
                <div class="flex items-center flex-1">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center
                        {{ $loop->first ? 'bg-primary-600 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-500' }}"
                        @if($loop->first) x-data="{ active: true }" @endif>
                        {{ $loop->iteration }}
                    </div>
                    @if(!$loop->last)
                        <div class="flex-1 h-1 mx-2 {{ $loop->first ? 'bg-primary-600' : 'bg-gray-200 dark:bg-gray-700' }}"></div>
                    @endif
                    <span class="text-sm font-medium {{ $loop->first ? 'text-primary-600' : 'text-gray-500' }} hidden sm:block">{{ $step }}</span>
                </div>
            @endforeach
        </div>

        <a href="{{ route('installer.requirements') }}"
            class="block w-full py-3 px-6 bg-primary-600 text-white rounded-lg font-semibold text-center hover:bg-primary-700 transition-colors">
            Start Installation
        </a>
    </div>

    <div class="mt-6 text-center text-sm text-gray-500 dark:text-gray-400">
        <p>Requirements: PHP 8.3+, MySQL/MariaDB, PDO MySQL, OpenSSL, Mbstring, Curl, Zip, GD</p>
        <p class="mt-1">No root access, no Docker, no Redis, no Supervisor required.</p>
    </div>
</div>
@endsection