@extends('layouts.app')
@section('title', 'Plan Create')

@section('content')
<div class="max-w-3xl">
    <h1 class="text-xl font-bold text-white mb-4">Plan Create</h1>

    <form method="POST" action="{{ route('admin.packages.store') }}" id="packageForm"
        class="bg-slate-900/60 backdrop-blur-lg rounded-2xl border border-slate-700/50 p-6 space-y-4">
        @csrf

        {{-- Plan Name --}}
        <div>
            <label class="block text-sm font-medium text-slate-300 mb-1.5">Plan Name</label>
            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Enter Plan Name"
                class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
        </div>

        {{-- Price + OTC --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Price (Tk) <span class="text-rose-400">*</span></label>
                <input type="number" name="monthly_price" value="{{ old('monthly_price') }}" min="0" step="0.01" required placeholder="Enter Plan Price"
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">OTC <span class="text-slate-500 text-xs">(optional)</span></label>
                <input type="number" name="otc" value="{{ old('otc', 0) }}" min="0" step="0.01" placeholder="0"
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
            </div>
        </div>

        {{-- Speed + Data Volume --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Speed (Mbps) <span class="text-rose-400">*</span></label>
                <input type="number" name="speed_mbps" id="speedMbps" value="{{ old('speed_mbps', round(($old_dl ?? 10240) / 1000)) }}" min="1" required placeholder="Enter Speed"
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
                <input type="hidden" name="download_speed" id="downloadSpeed" value="{{ old('download_speed', 10240) }}">
                <input type="hidden" name="upload_speed" id="uploadSpeed" value="{{ old('upload_speed', 10240) }}">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Data Volume(GB)</label>
                <input type="number" name="volume_gb" value="{{ old('volume_gb') }}" min="0" placeholder="0"
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
            </div>
        </div>

        {{-- Validity Day + Hour --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Validity Day <span class="text-rose-400">*</span></label>
                <input type="number" name="validity" value="{{ old('validity', 30) }}" min="1" required placeholder="Enter Validity Day"
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Validity Hour <span class="text-slate-500 text-xs">(optional)</span></label>
                <input type="number" name="validity_hour" value="{{ old('validity_hour', 0) }}" min="0" max="23" placeholder="0"
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
            </div>
        </div>

        {{-- Mikrotik Server + Protocol --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Mikrotik Server <span class="text-rose-400">*</span></label>
                <select name="router_id" id="routerSelect" required
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
                    <option value="">Choose Server</option>
                    @foreach($routers as $router)
                    <option value="{{ $router->id }}" @selected(old('router_id') == $router->id)>{{ $router->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Protocol <span class="text-rose-400">*</span></label>
                <select name="connection_type" id="protocolSelect" required
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
                    <option value="">Select Protocol</option>
                    <option value="pppoe" @selected(old('connection_type') === 'pppoe')>PPPoE</option>
                    <option value="hotspot" @selected(old('connection_type') === 'hotspot')>Hotspot</option>
                </select>
            </div>
        </div>

        {{-- Mikrotik Profile + Plan Status --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Mikrotik Profile <span class="text-rose-400">*</span></label>
                <div class="flex gap-2">
                    <select name="profile_name" id="profileSelect" required
                        class="flex-1 px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
                        <option value="">Select Server First</option>
                    </select>
                    <button type="button" id="fetchBtn" onclick="fetchProfiles()" disabled
                        class="px-3 py-2.5 rounded-lg border border-slate-600 text-slate-200 hover:bg-slate-700 text-sm whitespace-nowrap disabled:opacity-50 disabled:cursor-not-allowed">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Plan Status</label>
                <select name="is_active"
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
                    <option value="1" @selected(old('is_active', 1) == 1)>Enabled</option>
                    <option value="0" @selected(old('is_active') == 0)>Disabled</option>
                </select>
            </div>
        </div>

        {{-- Plan Privacy + Card Color --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Plan Privacy</label>
                <div class="flex items-center gap-6 mt-2">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-300 cursor-pointer">
                        <input type="radio" name="privacy" value="private" {{ old('privacy', 'private') === 'private' ? 'checked' : '' }}
                            class="w-4 h-4 text-cyan-500 bg-slate-900 border-slate-600 focus:ring-cyan-500">
                        Private
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-300 cursor-pointer">
                        <input type="radio" name="privacy" value="public" {{ old('privacy') === 'public' ? 'checked' : '' }}
                            class="w-4 h-4 text-cyan-500 bg-slate-900 border-slate-600 focus:ring-cyan-500">
                        Public
                    </label>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Card color:</label>
                <input type="color" name="color" value="{{ old('color', '#94a3b8') }}"
                    class="w-10 h-10 rounded cursor-pointer border border-slate-600 bg-slate-900">
            </div>
        </div>

        {{-- Submit --}}
        <div class="flex items-center gap-3 pt-2">
            <button type="submit"
                class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-semibold text-white bg-emerald-500 hover:bg-emerald-600 rounded-lg shadow-lg shadow-emerald-500/20 transition-colors">
                <i data-lucide="check-circle" class="w-4 h-4"></i> Create
            </button>
            <button type="reset"
                class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-semibold text-slate-300 bg-slate-700 hover:bg-slate-600 rounded-lg transition-colors">
                <i data-lucide="x" class="w-4 h-4"></i> Reset
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
const csrf = document.querySelector('meta[name=csrf-token]').content;
const routerSel = document.getElementById('routerSelect');
const protocolSel = document.getElementById('protocolSelect');
const fetchBtn = document.getElementById('fetchBtn');
const speedInput = document.getElementById('speedMbps');
const dlHidden = document.getElementById('downloadSpeed');
const ulHidden = document.getElementById('uploadSpeed');

// Speed Mbps -> Kbps conversion
speedInput.addEventListener('input', function () {
    const kbps = (parseInt(this.value) || 0) * 1000;
    dlHidden.value = kbps;
    ulHidden.value = kbps;
});

// Enable fetch when both server + protocol selected
function updateFetchBtn() {
    fetchBtn.disabled = !(routerSel.value && protocolSel.value);
}
routerSel.addEventListener('change', () => { updateFetchBtn(); resetProfiles(); });
protocolSel.addEventListener('change', () => { updateFetchBtn(); resetProfiles(); });

function resetProfiles() {
    const sel = document.getElementById('profileSelect');
    sel.innerHTML = '<option value="">Select Server First</option>';
}

async function fetchProfiles() {
    const status = document.getElementById('fetchStatus');
    fetchBtn.disabled = true;
    try {
        const res = await fetch('{{ url("admin/packages") }}/fetch-profiles', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ router_id: routerSel.value, connection_type: protocolSel.value })
        });
        const data = await res.json();
        if (!data.ok) {
            alert(data.message || 'Failed to fetch profiles');
            return;
        }
        const sel = document.getElementById('profileSelect');
        sel.innerHTML = '<option value="">Select Profile</option>' +
            data.profiles.map(p => `<option value="${p.name}">${p.name}${p['rate-limit'] ? ' (' + p['rate-limit'] + ')' : ''}</option>`).join('');
    } catch (e) {
        alert('Error: ' + e.message);
    }
    fetchBtn.disabled = false;
}
</script>
@endpush
@endsection