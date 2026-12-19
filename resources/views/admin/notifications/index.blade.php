@extends('layouts.app')
@section('title', 'Notifications')

@section('content')
@include('admin.partials._page-header', ['title' => 'Notifications', 'subtitle' => 'System alerts and updates'])

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    @if($notifications->isEmpty())
        @include('admin.partials._empty', ['message' => 'No notifications'])
    @else
        @foreach($notifications as $notif)
            <div class="border-b border-gray-100 dark:border-gray-700/50 p-4 flex items-start gap-3 {{ $notif->read_at ? 'bg-gray-50 dark:bg-gray-800/50' : 'bg-sky-50/50 dark:bg-sky-500/10' }}">
                <div class="w-8 h-8 rounded-lg flex items-center justify-center {{ $notif->read_at ? 'bg-gray-200 dark:bg-gray-600' : 'bg-sky-100 dark:bg-sky-900/40' }}">
                    <i data-lucide="bell" class="w-4 h-4 {{ $notif->read_at ? 'text-gray-500' : 'text-sky-600' }}"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-medium text-sm text-gray-900 dark:text-white">{{ $notif->data['title'] ?? 'Notification' }}</p>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $notif->data['message'] ?? '' }}</p>
                    <p class="text-xs text-gray-400 mt-1">{{ $notif->created_at->diffForHumans() }}</p>
                </div>
                @if(!$notif->read_at)
                    <form method="POST" action="{{ route('admin.notifications.read', $notif) }}">
                        @csrf
                        <button class="p-2 text-gray-400 hover:text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-500/10 rounded" title="Mark as read"><i data-lucide="check" class="w-4 h-4"></i></button>
                    </form>
                @else
                    <span class="text-xs text-gray-400">Read</span>
                @endif
            </div>
        @endforeach
        <div class="p-4 border-t border-gray-200 dark:border-gray-700">{{ $notifications->links() }}</div>
    @endif
</div>

@if($unread > 0)
    <div class="fixed bottom-6 right-6">
        <form method="POST" action="{{ route('admin.notifications.read-all') }}">
            @csrf
            <button class="px-4 py-2 rounded-lg bg-sky-600 text-white text-sm font-medium hover:bg-sky-700 shadow-lg">Mark All as Read ({{ $unread }})</button>
        </form>
    </div>
@endif
@endsection
