@extends('layouts.app')
@section('title', 'Settings')

@section('content')
@include('admin.partials._page-header', ['title' => 'Settings', 'subtitle' => 'Configure system behavior, billing, MikroTik & appearance'])

<form method="POST" action="{{ route('admin.settings.save') }}" class="space-y-6">
    @csrf

    {{-- Navigation tabs --}}
    <div class="border-b border-gray-200 dark:border-gray-700">
        <nav class="flex gap-1" aria-label="Settings groups">
            @foreach(['general' => 'General', 'billing' => 'Billing', 'mikrotik' => 'MikroTik', 'appearance' => 'Appearance', 'notifications' => 'Notifications'] as $key => $label)
                <button type="button" onclick="showGroup('{{ $key }}')" id="tab-{{ $key }}" class="px-4 py-2.5 text-sm font-medium border-b-2 {{ $loop->first ? 'border-sky-600 text-sky-600' : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300' }}">{{ $label }}</button>
            @endforeach
        </nav>
    </div>

    {{-- General --}}
    <div id="group-general" class="group-pane">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 space-y-4">
            @foreach($settings->where('group', 'general') as $s)
                <div class="flex items-center justify-between">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300 flex items-center gap-2">
                        @if($s->label) <i data-lucide="info" class="w-4 h-4 text-gray-400" title="{{ $s->description }}"></i> @endif
                        {{ $s->label ?? $s->key }}
                    </label>
                    @if($s->type === 'boolean')
                        <input type="hidden" name="settings[{{ $s->key }}]" value="0">
                        <input type="checkbox" name="settings[{{ $s->key }}]" value="1" @checked($s->value) class="rounded border-gray-300 text-sky-600">
                    @else
                        <input type="{{ $s->type ?? 'text' }}" name="settings[{{ $s->key }}]" value="{{ $s->value }}" class="w-64 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- Billing --}}
    <div id="group-billing" class="group-pane hidden">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 space-y-4">
            @foreach($settings->where('group', 'billing') as $s)
                <div class="flex items-center justify-between">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300 flex items-center gap-2">
                        @if($s->label) <i data-lucide="info" class="w-4 h-4 text-gray-400" title="{{ $s->description }}"></i> @endif
                        {{ $s->label ?? $s->key }}
                    </label>
                    @if($s->type === 'boolean')
                        <input type="hidden" name="settings[{{ $s->key }}]" value="0">
                        <input type="checkbox" name="settings[{{ $s->key }}]" value="1" @checked($s->value) class="rounded border-gray-300 text-sky-600">
                    @else
                        <input type="{{ $s->type ?? 'text' }}" name="settings[{{ $s->key }}]" value="{{ $s->value }}" class="w-64 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- MikroTik --}}
    <div id="group-mikrotik" class="group-pane hidden">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 space-y-4">
            @foreach($settings->where('group', 'mikrotik') as $s)
                <div class="flex items-center justify-between">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300 flex items-center gap-2">
                        @if($s->label) <i data-lucide="info" class="w-4 h-4 text-gray-400" title="{{ $s->description }}"></i> @endif
                        {{ $s->label ?? $s->key }}
                    </label>
                    @if($s->type === 'boolean')
                        <input type="hidden" name="settings[{{ $s->key }}]" value="0">
                        <input type="checkbox" name="settings[{{ $s->key }}]" value="1" @checked($s->value) class="rounded border-gray-300 text-sky-600">
                    @else
                        <input type="{{ $s->type ?? 'text' }}" name="settings[{{ $s->key }}]" value="{{ $s->value }}" class="w-64 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- Appearance --}}
    <div id="group-appearance" class="group-pane hidden">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Dashboard Widgets</label>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    @php $widgets = ['customers' => 'Customer Stats', 'billing' => 'Billing Stats', 'network' => 'Network Stats', 'charts' => 'Charts']; @endphp
                    @foreach($widgets as $key => $label)
                        <label class="inline-flex items-center gap-2 p-3 rounded-lg border border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700 cursor-pointer">
                            <input type="hidden" name="widgets[{{ $key }}]" value="0">
                            <input type="checkbox" name="widgets[{{ $key }}]" value="1" @checked($widgets[$key] ?? true) class="rounded border-gray-300 text-sky-600">
                            <span class="text-sm font-medium">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Notifications --}}
    <div id="group-notifications" class="group-pane hidden">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 space-y-4">
            @foreach($settings->where('group', 'notifications') as $s)
                <div class="flex items-center justify-between">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300 flex items-center gap-2">
                        @if($s->label) <i data-lucide="info" class="w-4 h-4 text-gray-400" title="{{ $s->description }}"></i> @endif
                        {{ $s->label ?? $s->key }}
                    </label>
                    @if($s->type === 'boolean')
                        <input type="hidden" name="settings[{{ $s->key }}]" value="0">
                        <input type="checkbox" name="settings[{{ $s->key }}]" value="1" @checked($s->value) class="rounded border-gray-300 text-sky-600">
                    @else
                        <input type="{{ $s->type ?? 'text' }}" name="settings[{{ $s->key }}]" value="{{ $s->value }}" class="w-64 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-900 text-sm">
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex items-center gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
        <button type="submit" name="redirect_back" value="1" class="px-5 py-2.5 bg-sky-600 text-white text-sm font-medium rounded-lg hover:bg-sky-700">Save Settings</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
function showGroup(name) {
    document.querySelectorAll('.group-pane').forEach(p => p.classList.add('hidden'));
    document.getElementById('group-' + name).classList.remove('hidden');
    document.querySelectorAll('[id^="tab-"]').forEach(t => { t.classList.remove('border-sky-600', 'text-sky-600'); t.classList.add('border-transparent', 'text-gray-500'); });
    document.getElementById('tab-' + name).classList.add('border-sky-600', 'text-sky-600');
    document.getElementById('tab-' + name).classList.remove('border-transparent', 'text-gray-500');
}
</script>
@endpush
