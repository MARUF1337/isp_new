{{-- OLT ONU sync (re-check) result banner — reads session('sync_result') --}}
@if(session('sync_result'))
    @php($sync = session('sync_result'))
    <div class="mb-6 rounded-lg border px-4 py-3 text-sm {{ ($sync['ok'] ?? false) ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/30 dark:text-emerald-300' : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-800 dark:bg-rose-950/30 dark:text-rose-300' }}">
        <p class="font-medium">{{ $sync['message'] ?? 'Sync finished.' }}</p>
        @if(!empty($sync['raw']))
            <details class="mt-2">
                <summary class="cursor-pointer opacity-70">CLI output preview</summary>
                <pre class="mt-2 whitespace-pre-wrap text-xs opacity-80">{{ $sync['raw'] }}</pre>
            </details>
        @endif
    </div>
@endif
