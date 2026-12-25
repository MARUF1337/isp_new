@extends('layouts.app')
@section('title', 'Expiry Warning Settings')

@section('content')
<div class="max-w-4xl mx-auto">
    @include('admin.partials._page-header', ['title' => 'Expiry Warning Settings', 'subtitle' => 'Configure automatic expiry warnings for customers'])

    <form method="POST" action="{{ route('admin.settings.save') }}" id="expiryForm"
        class="bg-slate-900/60 backdrop-blur-lg rounded-2xl border border-slate-700/50 p-6 space-y-6">
        @csrf
        <input type="hidden" name="group" value="expiry">

        {{-- Enable --}}
        <div class="flex items-center gap-3">
            <input type="hidden" name="expiry_enabled" value="0">
            <input type="checkbox" name="expiry_enabled" value="1" @checked(old('expiry_enabled', config('settings.expiry_enabled', 1)))
                id="expiryEnabled"
                class="w-5 h-5 rounded border-slate-600 bg-slate-900 text-cyan-500 focus:ring-cyan-500">
            <label for="expiryEnabled" class="text-sm font-medium text-slate-300">Enable Expiry Warning</label>
        </div>
        <p class="text-xs text-slate-500 -mt-4 ml-8">When enabled, customers will see a warning before their account expires.</p>

        {{-- Days Before --}}
        <div>
            <label class="block text-sm font-medium text-slate-300 mb-1.5">Show Warning Before (Days)</label>
            <input type="number" name="expiry_days_before" value="{{ old('expiry_days_before', config('settings.expiry_days_before', 5)) }}" min="1" max="30"
                class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
            <p class="mt-1 text-[11px] text-slate-500">Warning will appear when account expires within this many days.</p>
        </div>

        {{-- Warning Title --}}
        <div>
            <label class="block text-sm font-medium text-slate-300 mb-1.5">Warning Title</label>
            <input type="text" name="expiry_warning_title" value="{{ old('expiry_warning_title', config('settings.expiry_warning_title', 'Account Expiry Warning')) }}"
                class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
        </div>

        {{-- Warning Message --}}
        <div>
            <label class="block text-sm font-medium text-slate-300 mb-1.5">Warning Message Template</label>
            <textarea name="expiry_warning_message" rows="3"
                class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500 resize-none">{{ old('expiry_warning_message', config('settings.expiry_warning_message', 'Your account will expire in {days_left} day(s) on {expire_date}. Please renew your package to avoid service interruption.')) }}</textarea>
            <p class="mt-1 text-[11px] text-slate-500">Placeholders: <code class="text-rose-400">{days_left}</code> = remaining days, <code class="text-rose-400">{expire_date}</code> = expiry date</p>
        </div>

        {{-- Display Type --}}
        <div>
            <label class="block text-sm font-medium text-slate-300 mb-1.5">Display Type</label>
            <select name="expiry_display_type"
                class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
                <option value="popup" @selected(old('expiry_display_type', config('settings.expiry_display_type', 'alert')) === 'popup')>Popup</option>
                <option value="alert" @selected(old('expiry_display_type') === 'alert')>Alert box</option>
                <option value="card" @selected(old('expiry_display_type') === 'card')>Card widget</option>
            </select>
        </div>

        {{-- Expired Message --}}
        <div class="border-t border-slate-700/50 pt-5">
            <h3 class="text-sm font-medium text-slate-300 mb-4">🔴 Already Expired Message</h3>
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-1.5">Expired Title</label>
                    <input type="text" name="expiry_expired_title" value="{{ old('expiry_expired_title', config('settings.expiry_expired_title', 'Account Expired')) }}"
                        class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-1.5">Expired Message Template</label>
                    <textarea name="expiry_expired_message" rows="2"
                        class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500 resize-none">{{ old('expiry_expired_message', config('settings.expiry_expired_message', 'Your account has expired on {expire_date}. Please renew to continue service.')) }}</textarea>
                    <p class="mt-1 text-[11px] text-slate-500">Shown when account has already expired. Placeholder: <code class="text-rose-400">{expire_date}</code></p>
                </div>
            </div>
        </div>

        {{-- Submit --}}
        <div class="flex items-center gap-3 pt-4 border-t border-slate-700/50">
            <button type="submit"
                class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-lg shadow-lg shadow-emerald-500/20 transition-colors">
                <i data-lucide="save" class="w-4 h-4"></i> Save Settings
            </button>
            <a href="{{ route('admin.notifications.index') }}"
                class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-semibold text-slate-300 bg-slate-700 hover:bg-slate-600 rounded-lg transition-colors">
                <i data-lucide="x" class="w-4 h-4"></i> Cancel
            </a>
        </div>
    </form>
</div>
@endsection