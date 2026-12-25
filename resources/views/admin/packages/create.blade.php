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

        {{-- Validity Day + Hour + Unit --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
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
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Validity Unit <span class="text-rose-400">*</span></label>
                <select name="validity_unit" required
                    class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
                    <option value="days" @selected(old('validity_unit', 'days') === 'days')>Days</option>
                    <option value="months" @selected(old('validity_unit') === 'months')>Months</option>
                </select>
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
                        title="Reload profiles from the router"
                        class="px-3 py-2.5 rounded-lg border border-slate-600 text-slate-200 hover:bg-slate-700 text-sm whitespace-nowrap disabled:opacity-50 disabled:cursor-not-allowed">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    </button>
                </div>
                <div id="newProfileWrap" class="mt-2 hidden">
                    <input type="text" id="newProfileName" name="profile_name" disabled
                        placeholder="New profile name - will be created on the router"
                        class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-cyan-700/60 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-400">
                </div>
                <p id="fetchStatus" class="mt-1.5 text-[11px] text-slate-500">Choose a Mikrotik Server and Protocol - profiles load automatically.</p>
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
const pkgForm = document.getElementById('packageForm');
const routerSel = document.getElementById('routerSelect');
const protocolSel = document.getElementById('protocolSelect');
const fetchBtn = document.getElementById('fetchBtn');
const profileSel = document.getElementById('profileSelect');
const newWrap = document.getElementById('newProfileWrap');
const newInput = document.getElementById('newProfileName');
const statusEl = document.getElementById('fetchStatus');
const speedInput = document.getElementById('speedMbps');
const dlHidden = document.getElementById('downloadSpeed');
const ulHidden = document.getElementById('uploadSpeed');
const oldProfile = @json(old('profile_name', ''));

const NEW_PROFILE = '__new__';
const NEW_LABEL = 'Create new profile on the router...';
let loadedKey = '';

// Speed Mbps -> Kbps conversion
speedInput.addEventListener('input', function () {
    const kbps = (parseInt(this.value) || 0) * 1000;
    dlHidden.value = kbps;
    ulHidden.value = kbps;
});

function setStatus(text, tone) {
    const colors = { error: 'text-rose-400', ok: 'text-emerald-400', busy: 'text-cyan-400' };
    statusEl.className = 'mt-1.5 text-[11px] ' + (colors[tone] || 'text-slate-500');
    statusEl.textContent = text;
}

function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function selectionKey() {
    return routerSel.value + '|' + protocolSel.value;
}

function updateFetchBtn() {
    fetchBtn.disabled = !(routerSel.value && protocolSel.value);
}

function hideNewProfile() {
    newWrap.classList.add('hidden');
    newInput.disabled = true;
    newInput.value = '';
}

function resetProfiles(message) {
    loadedKey = '';
    profileSel.disabled = false;
    profileSel.innerHTML = '<option value="">Select a profile</option>';
    hideNewProfile();
    updateFetchBtn();
    if (message) setStatus(message);
}

function autoFetch() {
    if (routerSel.value && protocolSel.value && loadedKey !== selectionKey()) {
        fetchProfiles();
    }
}

routerSel.addEventListener('change', () => {
    resetProfiles(routerSel.value ? 'Loading profiles...' : 'Choose a Mikrotik Server first.');
    autoFetch();
});

protocolSel.addEventListener('change', () => {
    resetProfiles(protocolSel.value ? 'Loading profiles...' : 'Choose a Protocol first.');
    autoFetch();
});

profileSel.addEventListener('change', () => {
    if (profileSel.value === NEW_PROFILE) {
        newWrap.classList.remove('hidden');
        newInput.disabled = false;
        setStatus('Type the new profile name. It will be created on the router when you save.', 'busy');
        newInput.focus();
    } else {
        hideNewProfile();
        setStatus(profileSel.value ? 'Profile ready - save to map this plan to it.' : '');
    }
});

// Keep whatever the user had picked while the fetch was in flight
// (a fast "Create new profile" click must not be lost when it resolves).
function keepPrevSelection(prev) {
    if (!prev) return;
    if (prev === NEW_PROFILE) {
        profileSel.value = NEW_PROFILE;
        newWrap.classList.remove('hidden');
        newInput.disabled = false;
        return;
    }
    if (profileSel.querySelector('option[value="' + CSS.escape(prev) + '"]')) {
        profileSel.value = prev;
    }
}

async function fetchProfiles() {
    if (!routerSel.value || !protocolSel.value) return;

    const key = selectionKey();
    const label = routerSel.options[routerSel.selectedIndex].text;
    const prev = profileSel.value;
    fetchBtn.disabled = true;
    setStatus('Loading profiles from ' + label + ' (' + protocolSel.value.toUpperCase() + ')...', 'busy');

    try {
        const res = await fetch('{{ route("admin.packages.fetch-profiles") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ router_id: routerSel.value, connection_type: protocolSel.value })
        });
        const data = await res.json();

        if (!data.ok) {
            setStatus(data.message || 'Could not load profiles from the router.', 'error');
            profileSel.innerHTML = '<option value="">Could not load profiles</option>' +
                '<option value="' + NEW_PROFILE + '">' + NEW_LABEL + '</option>';
            keepPrevSelection(prev);
            updateFetchBtn();
            return;
        }

        loadedKey = key;
        const profiles = data.profiles || [];

        if (!profiles.length) {
            profileSel.innerHTML = '<option value="">No profile on this router yet</option>' +
                '<option value="' + NEW_PROFILE + '">' + NEW_LABEL + '</option>';
            setStatus('No ' + protocolSel.value.toUpperCase() + ' profile found on ' + label +
                '. Choose "Create new profile" and save - it will be created automatically.', 'error');
            keepPrevSelection(prev);
            updateFetchBtn();
            return;
        }

        profileSel.innerHTML = '<option value="">Select a profile</option>' +
            profiles.map(p => '<option value="' + escapeHtml(p.name) + '">' + escapeHtml(p.name) +
                (p.rate_limit ? ' - ' + escapeHtml(p.rate_limit) : '') + '</option>').join('') +
            '<option value="' + NEW_PROFILE + '">' + NEW_LABEL + '</option>';

        // Restore the value from a failed validation round-trip, if any.
        if (oldProfile && profileSel.querySelector('option[value="' + CSS.escape(oldProfile) + '"]')) {
            profileSel.value = oldProfile;
            setStatus(profiles.length + ' profile(s) loaded from ' + label + '.', 'ok');
            updateFetchBtn();
            return;
        }

        keepPrevSelection(prev);
        setStatus(profiles.length + ' profile(s) loaded from ' + label + '.', 'ok');
    } catch (e) {
        setStatus('Error: ' + e.message, 'error');
    }

    updateFetchBtn();
}

// Send exactly one profile_name: either the select or the new-profile text box.
pkgForm.addEventListener('submit', function (e) {
    if (profileSel.value === NEW_PROFILE) {
        if (!newInput.value.trim()) {
            e.preventDefault();
            setStatus('Type a name for the new profile.', 'error');
            newInput.focus();
            return;
        }
        profileSel.disabled = true;
    } else {
        newInput.disabled = true;
    }
});

pkgForm.addEventListener('reset', () => {
    setTimeout(() => resetProfiles('Choose a Mikrotik Server and Protocol - profiles load automatically.'), 0);
});

updateFetchBtn();
autoFetch();
</script>
@endpush
@endsection