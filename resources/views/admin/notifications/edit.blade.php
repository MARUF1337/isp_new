@extends('layouts.app')
@section('title', 'Edit Notification')

@section('content')
<div class="max-w-5xl mx-auto">
    @include('admin.partials._page-header', ['title' => 'Edit: ' . $notification->title, 'subtitle' => 'Update notification details'])

    <form method="POST" action="{{ route('admin.notifications.update', $notification) }}"
        class="bg-slate-900/60 backdrop-blur-lg rounded-2xl border border-slate-700/50 p-6 space-y-5">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            {{-- Category --}}
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Notification Category <span class="text-rose-400">*</span></label>
                <select name="category" required
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
                    <option value="general" @selected(old('category', $notification->category) === 'general')>Manual / General</option>
                    <option value="maintenance" @selected(old('category') === 'maintenance')>Maintenance</option>
                    <option value="promo" @selected(old('category') === 'promo')>Promotion</option>
                    <option value="expiry" @selected(old('category') === 'expiry')>Expiry Warning</option>
                </select>
            </div>

            {{-- Title --}}
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Title <span class="text-rose-400">*</span></label>
                <input type="text" name="title" value="{{ old('title', $notification->title) }}" required placeholder="e.g. Network Maintenance Notice"
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
            </div>
        </div>

        {{-- Message --}}
        <div>
            <label class="block text-sm font-medium text-slate-300 mb-1.5">Message <span class="text-rose-400">*</span></label>
            <textarea name="message" rows="4" required placeholder="Write your notification message here..."
                class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500 resize-none">{{ old('message', $notification->message) }}</textarea>
            <p class="mt-1 text-[11px] text-slate-500">For system notifications, you can use: <code class="text-rose-400">{days_left}</code>, <code class="text-rose-400">{expire_date}</code></p>
        </div>

        {{-- Code --}}
        <div>
            <label class="block text-sm font-medium text-slate-300 mb-1.5">Notification Code</label>
            <select name="code"
                class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
                <option value="general" @selected(old('code', $notification->code) === 'general')>General</option>
                <option value="maintenance" @selected(old('code') === 'maintenance')>Maintenance</option>
                <option value="payment" @selected(old('code') === 'payment')>Payment</option>
                <option value="expiry" @selected(old('code') === 'expiry')>Expiry</option>
            </select>
        </div>

        {{-- Priority + Display + Status --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Priority <span class="text-rose-400">*</span></label>
                <select name="priority" required
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
                    <option value="low" @selected(old('priority', $notification->priority) === 'low')>Low</option>
                    <option value="normal" @selected(old('priority') === 'normal')>Normal</option>
                    <option value="high" @selected(old('priority') === 'high')>High</option>
                    <option value="urgent" @selected(old('priority') === 'urgent')>Urgent</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Display Type <span class="text-rose-400">*</span></label>
                <select name="display_type" required
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
                    <option value="popup" @selected(old('display_type', $notification->display_type) === 'popup')>Popup</option>
                    <option value="alert" @selected(old('display_type') === 'alert')>Alert Box</option>
                    <option value="card" @selected(old('display_type') === 'card')>Card</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Status</label>
                <select name="status"
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
                    <option value="active" @selected(old('status', $notification->status) === 'active')>Active</option>
                    <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                </select>
            </div>
        </div>

        {{-- Target Audience --}}
        <div>
            <label class="block text-sm font-medium text-slate-300 mb-1.5">Target Audience <span class="text-rose-400">*</span></label>
            <select name="target_audience" required
                class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
                <option value="all" @selected(old('target_audience', $notification->target_audience) === 'all')>All Customers</option>
                <option value="pppoe" @selected(old('target_audience') === 'pppoe')>PPPoE Only</option>
                <option value="hotspot" @selected(old('target_audience') === 'hotspot')>Hotspot Only</option>
                <option value="due" @selected(old('target_audience') === 'due')>Due Customers</option>
                <option value="expired" @selected(old('target_audience') === 'expired')>Expired Customers</option>
            </select>
        </div>

        {{-- Dates --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Start Date & Time <span class="text-rose-400">*</span></label>
                <input type="datetime-local" name="start_date" value="{{ old('start_date', $notification->start_date?->format('Y-m-d\TH:i')) }}" required
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">End Date & Time <span class="text-rose-400">*</span></label>
                <input type="datetime-local" name="end_date" value="{{ old('end_date', $notification->end_date?->format('Y-m-d\TH:i')) }}" required
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
            </div>
        </div>

        {{-- Options --}}
        <div class="flex items-center gap-6">
            <label class="inline-flex items-center gap-2 text-sm text-slate-300 cursor-pointer">
                <input type="hidden" name="dismissible" value="0">
                <input type="checkbox" name="dismissible" value="1" @checked(old('dismissible', $notification->dismissible))
                    class="w-4 h-4 rounded border-slate-600 bg-slate-900 text-cyan-500 focus:ring-cyan-500">
                Dismissible by Customer
            </label>
            <label class="inline-flex items-center gap-2 text-sm text-slate-300 cursor-pointer">
                <input type="hidden" name="pinned" value="0">
                <input type="checkbox" name="pinned" value="1" @checked(old('pinned', $notification->pinned))
                    class="w-4 h-4 rounded border-slate-600 bg-slate-900 text-cyan-500 focus:ring-cyan-500">
                Pin to Top
            </label>
        </div>

        {{-- Submit --}}
        <div class="flex items-center gap-3 pt-4 border-t border-slate-700/50">
            <button type="submit"
                class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-lg shadow-lg shadow-emerald-500/20 transition-colors">
                <i data-lucide="check-circle" class="w-4 h-4"></i> Update Notification
            </button>
            <a href="{{ route('admin.notifications.index') }}"
                class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-semibold text-slate-300 bg-slate-700 hover:bg-slate-600 rounded-lg transition-colors">
                <i data-lucide="x" class="w-4 h-4"></i> Cancel
            </a>
        </div>
    </form>
</div>
@endsection