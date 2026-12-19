@extends('layouts.app')
@section('title', 'Reports')

@section('content')
@include('admin.partials._page-header', ['title' => 'Reports', 'subtitle' => 'Business intelligence & financial reporting'])

<div class="grid md:grid-cols-2 gap-6">
    @php
        $cards = [
            ['route' => 'admin.reports.collection', 'icon' => 'banknote', 'color' => 'green', 'title' => 'Collection Report', 'desc' => 'Daily payments, methods breakdown, collector-wise list'],
            ['route' => 'admin.reports.revenue', 'icon' => 'trending-up', 'color' => 'blue', 'title' => 'Revenue & Profit/Loss', 'desc' => 'Monthly revenue vs expenses with profit calculation'],
            ['route' => 'admin.reports.due', 'icon' => 'alert-circle', 'color' => 'red', 'title' => 'Due Report', 'desc' => 'Outstanding customers and unpaid invoices'],
            ['route' => 'admin.reports.package-sales', 'icon' => 'package', 'color' => 'violet', 'title' => 'Package & Reseller Sales', 'desc' => 'Package-wise sales, reseller commission summary'],
        ];
    @endphp
    @foreach($cards as $card)
        <a href="{{ route($card['route']) }}" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 hover:shadow-md transition-shadow group">
            <div class="flex items-start gap-4">
                <div class="rounded-xl p-3 group-hover:scale-105 transition-transform
                    {{ $card['color'] === 'green' ? 'bg-emerald-50 dark:bg-emerald-500/10' : ($card['color'] === 'blue' ? 'bg-sky-50 dark:bg-sky-500/10' : ($card['color'] === 'red' ? 'bg-rose-50 dark:bg-rose-500/10' : 'bg-violet-50 dark:bg-violet-500/10')) }}">
                    <i data-lucide="{{ $card['icon'] }}" class="w-6 h-6 {{ $card['color'] === 'green' ? 'text-emerald-600' : ($card['color'] === 'blue' ? 'text-sky-600' : ($card['color'] === 'red' ? 'text-rose-600' : 'text-violet-600')) }}"></i>
                </div>
                <div>
                    <h2 class="font-semibold text-gray-900 dark:text-white">{{ $card['title'] }}</h2>
                    <p class="mt-1 text-sm text-gray-500">{{ $card['desc'] }}</p>
                </div>
                <i data-lucide="arrow-right" class="w-5 h-5 ml-auto text-gray-300 group-hover:text-sky-500 group-hover:translate-x-1 transition-all"></i>
            </div>
        </a>
    @endforeach
</div>
@endsection
