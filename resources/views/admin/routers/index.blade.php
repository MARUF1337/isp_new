@extends('layouts.app')
@section('title', 'Server Mikrotik')

@section('content')
<div x-data="serverManager()" x-init="init()" x-cloak>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-white">Server Mikrotik</h1>
        <nav class="mt-1 flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
            <span>{{ config('app.name', 'MINJU ISP BILLING') }}</span>
            <i data-lucide="chevron-right" class="w-3 h-3"></i>
            <span>Server</span>
            <i data-lucide="chevron-right" class="w-3 h-3"></i>
            <span class="text-slate-500">Server Mikrotik</span>
        </nav>
    </div>
</div>

<div class="bg-slate-900/60 backdrop-blur-lg rounded-2xl border border-slate-700/50 overflow-hidden">
    <div class="p-4 border-b border-slate-700/50">
        <button type="button" @click="openAdd()"
            class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-rose-500 hover:bg-rose-600 rounded-lg shadow-lg shadow-rose-500/20 transition-colors">
            <i data-lucide="plus-circle" class="w-4 h-4"></i> Add Server
        </button>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-800/60 text-slate-400 text-xs uppercase tracking-wider">
                <tr>
                    <th class="text-left px-4 py-3 font-semibold">ID</th>
                    <th class="text-left px-4 py-3 font-semibold">Name</th>
                    <th class="text-left px-4 py-3 font-semibold">Status</th>
                    <th class="text-left px-4 py-3 font-semibold">IP</th>
                    <th class="text-left px-4 py-3 font-semibold">DNS Name</th>
                    <th class="text-left px-4 py-3 font-semibold">Port</th>
                    <th class="text-left px-4 py-3 font-semibold">WinPort</th>
                    <th class="text-left px-4 py-3 font-semibold">WebPort</th>
                    <th class="text-left px-4 py-3 font-semibold">Username</th>
                    <th class="text-left px-4 py-3 font-semibold">Password</th>
                    <th class="text-right px-4 py-3 font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/80 text-slate-300">
                @forelse($routers as $router)
                <tr class="hover:bg-slate-800/40 transition-colors">
                    <td class="px-4 py-3 text-slate-400">{{ $router->id }}</td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-1.5">
                            <span class="font-semibold text-white">{{ $router->name }}</span>
                            <button type="button" @click="copy('{{ $router->name }}')" class="p-1 text-slate-500 hover:text-cyan-400" title="Copy name">
                                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                        <div class="mt-1 flex items-center gap-1.5 text-xs">
                            <span class="w-2 h-2 rounded-full ping-dot" data-ping-dot="{{ $router->id }}"
                                style="background: {{ $router->is_online ? '#22c55e' : '#ef4444' }}"></span>
                            <span class="ping-text text-slate-400" data-ping-text="{{ $router->id }}">
                                @if($router->is_online) Online Ping: — @else Ping failed @endif
                            </span>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 rounded-full text-xs font-bold {{ $router->is_enabled ? 'bg-emerald-500/15 text-emerald-400' : 'bg-slate-600/40 text-slate-400' }}">
                            {{ $router->is_enabled ? 'Active' : 'Disabled' }}
                        </span>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-1.5">
                            <span>{{ $router->host }}</span>
                            <button type="button" @click="copy('{{ $router->host }}')" class="p-1 text-slate-500 hover:text-cyan-400" title="Copy IP">
                                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-1.5">
                            <span class="text-slate-400">{{ $router->dns_name ?? '—' }}</span>
                            @if($router->dns_name)
                            <button type="button" @click="copy('{{ $router->dns_name }}')" class="p-1 text-slate-500 hover:text-cyan-400" title="Copy DNS">
                                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                            </button>
                            @endif
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-1.5">
                            <span>{{ $router->port }}</span>
                            <button type="button" @click="copy('{{ $router->port }}')" class="p-1 text-slate-500 hover:text-cyan-400" title="Copy port">
                                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-slate-400">{{ $router->winbox_port ?? '—' }}</td>
                    <td class="px-4 py-3 text-slate-400">{{ $router->web_port ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-1.5">
                            <span>{{ $router->username }}</span>
                            <button type="button" @click="copy('{{ $router->username }}')" class="p-1 text-slate-500 hover:text-cyan-400" title="Copy username">
                                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-1.5">
                            <span class="tracking-widest">••••••</span>
                            <button type="button" @click="copy('••••••')" class="p-1 text-slate-500 hover:text-cyan-400" title="Password hidden">
                                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center justify-end gap-1">
                            @php
                                $editData = json_encode($router->only(['id','name','host','dns_name','port','winbox_port','web_port','username','protocol','connection_timeout']));
                                $drawerData = json_encode($router->only(['id','name','host','port','username','is_enabled']));
                            @endphp
                            <button type="button" data-edit="{{ $editData }}"
                                @click="openEdit(JSON.parse($el.dataset.edit))"
                                class="p-2 rounded-lg text-slate-400 hover:text-cyan-400 hover:bg-slate-800" title="Edit">
                                <i data-lucide="pencil" class="w-4 h-4"></i>
                            </button>
                            <button type="button" data-drawer="{{ $drawerData }}"
                                @click="openDrawer(JSON.parse($el.dataset.drawer))"
                                class="p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800" title="More actions">
                                <i data-lucide="more-vertical" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="11" class="px-4 py-10 text-center text-slate-500">No Mikrotik server added yet. Click <span class="text-rose-400 font-semibold">Add Server</span> to create one.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ================= Add / Edit Server Modal ================= --}}
<div x-show="modal.open" x-cloak x-transition.opacity class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" style="display:none">
    <div class="w-full max-w-3xl bg-slate-800 border border-slate-700 rounded-2xl shadow-2xl overflow-hidden" x-transition @click.outside="modal.open = false">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-700">
            <h3 class="flex items-center gap-2 text-lg font-bold text-white">
                <i data-lucide="server" class="w-5 h-5 text-cyan-400"></i>
                <span x-text="modal.mode === 'add' ? 'Add Mikrotik Server' : 'Edit Mikrotik Server'"></span>
            </h3>
            <button type="button" @click="modal.open = false" class="p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-700">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <form @submit.prevent="saveServer">
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5 max-h-[65vh] overflow-y-auto">
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-1.5">Router Name <span class="text-rose-400">*</span></label>
                    <input type="text" x-model="form.name" required placeholder="Enter name"
                        class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-1.5">Router IP <span class="text-rose-400">*</span></label>
                    <input type="text" x-model="form.host" required placeholder="Enter ip address"
                        class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-1.5">API Port <span class="text-rose-400">*</span></label>
                    <input type="number" x-model="form.port" required min="1" max="65535" placeholder="Enter port 7001 to 7999"
                        class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-1.5">Winbox Port</label>
                    <input type="number" x-model="form.winbox_port" min="1" max="65535" placeholder="e.g. 8291"
                        class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-1.5">Web Port</label>
                    <input type="number" x-model="form.web_port" min="1" max="65535" placeholder="e.g. 80"
                        class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-1.5">DNS Name (hotspot)</label>
                    <input type="text" x-model="form.dns_name" placeholder="Enter DNS Name for Hotspot"
                        class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-300 mb-1.5">API Username <span class="text-rose-400">*</span></label>
                    <div class="flex gap-2">
                        <input type="text" x-model="form.username" required placeholder="Enter username"
                            class="flex-1 px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
                        <button type="button" @click="generateUsername()"
                            class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-lg border border-slate-600 text-slate-200 hover:bg-slate-700 text-sm whitespace-nowrap">
                            <i data-lucide="user-plus" class="w-4 h-4"></i> Generate
                        </button>
                    </div>
                    <p class="mt-1.5 text-[11px] text-slate-500">Auto-format: <span class="text-pink-400 font-mono">tnrsoftApi-&lt;company-initials&gt;-&lt;router-initials&gt;</span></p>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-slate-300 mb-1.5">API Password <span class="text-rose-400">*</span></label>
                    <div class="flex gap-2">
                        <input type="text" x-model="form.password" :required="modal.mode === 'add'" placeholder="Enter password or generate one"
                            class="flex-1 px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
                        <button type="button" @click="form.password = randomPassword()"
                            class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-lg border border-slate-600 text-slate-200 hover:bg-slate-700 text-sm">
                            <i data-lucide="refresh-cw" class="w-4 h-4"></i> Generate
                        </button>
                        <button type="button" @click="copy(form.password)"
                            class="inline-flex items-center gap-1.5 px-3 py-2.5 rounded-lg border border-slate-600 text-slate-200 hover:bg-slate-700 text-sm">
                            <i data-lucide="copy" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <p class="mt-1.5 text-[11px] text-slate-500">Click <span class="text-slate-300 font-semibold">Generate</span> for a strong random password, or type your own.</p>
                </div>
            </div>

            <div class="px-6 py-4 border-t border-slate-700 flex items-center justify-end gap-3">
                <span x-show="modal.error" x-text="modal.error" class="mr-auto text-sm text-rose-400"></span>
                <button type="button" @click="modal.open = false"
                    class="px-5 py-2.5 rounded-lg border border-slate-600 text-slate-200 hover:bg-slate-700 text-sm font-medium">Cancel</button>
                <button type="submit" :disabled="modal.saving"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-semibold disabled:opacity-60">
                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                    <span x-text="modal.saving ? 'Saving…' : 'Save'"></span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- ================= Action Drawer ================= --}}
<div x-show="drawer.open" x-cloak x-transition.opacity class="fixed inset-0 z-[70] bg-black/50 backdrop-blur-sm" style="display:none">
    <aside class="absolute inset-y-0 right-0 w-full max-w-sm bg-slate-800 border-l border-slate-700 shadow-2xl overflow-y-auto"
        x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
        @click.outside="drawer.open = false">

        <div class="px-5 py-4 bg-indigo-600 flex items-start justify-between">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-full bg-white/20 flex items-center justify-center">
                    <i data-lucide="router" class="w-6 h-6 text-white"></i>
                </div>
                <div>
                    <div class="font-bold text-white" x-text="drawer.server?.name"></div>
                    <div class="flex items-center gap-2 mt-1">
                        <span class="px-2 py-0.5 rounded-full bg-white/25 text-white text-[11px] font-semibold" x-text="'ID #' + (drawer.server?.id ?? '')"></span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold"
                            :class="drawer.server?.is_enabled ? 'bg-emerald-400/90 text-white' : 'bg-slate-500 text-white'"
                            x-text="drawer.server?.is_enabled ? 'Active' : 'Disabled'"></span>
                    </div>
                </div>
            </div>
            <button type="button" @click="drawer.open = false" class="p-1.5 rounded-lg text-white/80 hover:text-white hover:bg-white/10">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>

        <div class="grid grid-cols-4 gap-2 p-4 bg-slate-900/60">
            <button type="button" @click="runAction('status')" :disabled="drawer.busy"
                class="flex flex-col items-center gap-1.5 py-3 rounded-xl bg-slate-700/70 hover:bg-slate-700 text-slate-200 text-xs font-medium transition-colors disabled:opacity-50">
                <i data-lucide="power" class="w-5 h-5"></i> Status
            </button>
            <button type="button" @click="runAction('restart')" :disabled="drawer.busy"
                class="flex flex-col items-center gap-1.5 py-3 rounded-xl bg-slate-700/70 hover:bg-slate-700 text-slate-200 text-xs font-medium transition-colors disabled:opacity-50">
                <i data-lucide="rotate-ccw" class="w-5 h-5"></i> Restart
            </button>
            <button type="button" @click="openEdit(drawer.server)"
                class="flex flex-col items-center gap-1.5 py-3 rounded-xl bg-slate-700/70 hover:bg-slate-700 text-slate-200 text-xs font-medium transition-colors">
                <i data-lucide="user-pen" class="w-5 h-5"></i> Edit
            </button>
            <button type="button" @click="runAction('sync')" :disabled="drawer.busy"
                class="flex flex-col items-center gap-1.5 py-3 rounded-xl bg-slate-700/70 hover:bg-slate-700 text-slate-200 text-xs font-medium transition-colors disabled:opacity-50">
                <i data-lucide="cloud-upload" class="w-5 h-5"></i> Sync
            </button>
        </div>

        <div x-show="drawer.msg" x-transition class="mx-4 mb-3 rounded-xl px-4 py-3 text-sm border"
            :class="drawer.ok ? 'bg-emerald-500/10 border-emerald-500/30 text-emerald-300' : 'bg-rose-500/10 border-rose-500/30 text-rose-300'">
            <span x-text="drawer.msg"></span>
        </div>

        <div class="px-5 py-4">
            <div class="text-[11px] font-bold uppercase tracking-widest text-slate-500 mb-2">Diagnostics &amp; Maintenance</div>
            <div class="space-y-1.5">
                <button type="button" @click="runAction('dns-flush')" :disabled="drawer.busy"
                    class="w-full flex items-center gap-3 px-3 py-3 rounded-xl bg-slate-700/50 hover:bg-slate-700 text-slate-200 text-sm transition-colors disabled:opacity-50">
                    <span class="w-9 h-9 rounded-full bg-slate-600 flex items-center justify-center flex-shrink-0"><i data-lucide="database-zap" class="w-5 h-5 text-slate-200"></i></span>
                    <span class="flex-1 text-left">DNS Flush</span>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-500"></i>
                </button>

                <button type="button" @click="runAction('backup')" :disabled="drawer.busy"
                    class="w-full flex items-center gap-3 px-3 py-3 rounded-xl bg-slate-700/50 hover:bg-slate-700 text-slate-200 text-sm transition-colors disabled:opacity-50">
                    <span class="w-9 h-9 rounded-full bg-blue-600 flex items-center justify-center flex-shrink-0"><i data-lucide="cloud-download" class="w-5 h-5 text-white"></i></span>
                    <span class="flex-1 text-left">Create Backup</span>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-500"></i>
                </button>

                <div x-data="{ openPass: false }">
                    <button type="button" @click="openPass = !openPass"
                        class="w-full flex items-center gap-3 px-3 py-3 rounded-xl bg-slate-700/50 hover:bg-slate-700 text-slate-200 text-sm transition-colors">
                        <span class="w-9 h-9 rounded-full bg-amber-600 flex items-center justify-center flex-shrink-0"><i data-lucide="arrow-right-left" class="w-5 h-5 text-white"></i></span>
                        <span class="flex-1 text-left">Password Change</span>
                        <i data-lucide="chevron-right" class="w-4 h-4 text-slate-500 transition-transform" :class="openPass ? 'rotate-90' : ''"></i>
                    </button>
                    <div x-show="openPass" x-cloak class="mt-2 ml-3 pl-3 border-l border-slate-700 space-y-2">
                        <input type="password" x-model="drawer.pass" placeholder="New API password"
                            class="w-full px-3 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 text-sm focus:outline-none focus:border-cyan-500">
                        <button type="button" @click="runAction('password')" :disabled="drawer.busy"
                            class="w-full px-3 py-2.5 rounded-lg bg-cyan-500 hover:bg-cyan-600 text-white text-sm font-semibold disabled:opacity-60">
                            Update Password
                        </button>
                    </div>
                </div>
            </div>

            <div class="my-4 border-t border-slate-700"></div>

            <div class="text-[11px] font-bold uppercase tracking-widest text-slate-500 mb-2">PPPoE</div>
            <div class="space-y-1.5">
                <button type="button" @click="runAction('mac-bind')" :disabled="drawer.busy"
                    class="w-full flex items-center gap-3 px-3 py-3 rounded-xl bg-slate-700/50 hover:bg-slate-700 text-slate-200 text-sm transition-colors disabled:opacity-50">
                    <span class="w-9 h-9 rounded-full bg-emerald-600 flex items-center justify-center flex-shrink-0"><i data-lucide="link" class="w-5 h-5 text-white"></i></span>
                    <span class="flex-1 text-left">PPP Mac Bind All</span>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-500"></i>
                </button>
            </div>
        </div>
    </aside>
</div>

</div>
@endsection

@push('scripts')
<script>
function serverManager() {
    return {
        modal: { open: false, mode: 'add', saving: false, error: '' },
        drawer: { open: false, server: null, busy: false, msg: '', ok: true, pass: '' },
        form: {},

        csrf() {
            return document.querySelector('meta[name=csrf-token]').content;
        },

        init() {
            const refresh = () => window.lucide && lucide.createIcons();
            refresh();
            this.pingAll();
            setInterval(() => this.pingAll(), 30000);
            document.addEventListener('alpine:initialized', refresh);
        },

        toast(text, ok = true) {
            window.dispatchEvent(new CustomEvent('minju-toast', { detail: { text, ok } }));
        },

        async post(url, body = {}) {
            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': this.csrf(),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(body),
            });
            const data = await res.json().catch(() => ({}));
            return { status: res.status, data };
        },

        async pingAll() {
            try {
                const { data } = await this.post('{{ route('admin.routers.ping') }}');
                (data.servers || []).forEach(s => {
                    const dot = document.querySelector(`[data-ping-dot="${s.id}"]`);
                    const txt = document.querySelector(`[data-ping-text="${s.id}"]`);
                    if (dot) dot.style.background = s.online ? '#22c55e' : '#ef4444';
                    if (txt) {
                        txt.textContent = s.online
                            ? 'Online Ping: ' + (s.ping_ms !== null ? s.ping_ms.toFixed(3) + 'ms' : '—')
                            : 'Ping failed';
                        txt.style.color = s.online ? '' : '#f87171';
                    }
                });
            } catch (e) { /* offline — keep last state */ }
        },

        copy(text) {
            navigator.clipboard?.writeText(text);
            this.toast('Copied: ' + text);
        },

        openAdd() {
            this.modal = { open: true, mode: 'add', saving: false, error: '' };
            this.form = { name: '', host: '', port: 8729, winbox_port: 8291, web_port: '', dns_name: '', username: '', password: '', protocol: 'api', connection_timeout: 10, is_enabled: 1 };
        },

        openEdit(server) {
            this.drawer.open = false;
            this.modal = { open: true, mode: 'edit', saving: false, error: '' };
            this.form = Object.assign({
                id: server.id, name: server.name, host: server.host, dns_name: server.dns_name || '',
                port: server.port, winbox_port: server.winbox_port || '', web_port: server.web_port || '',
                username: server.username, password: '', protocol: 'api', connection_timeout: 10, is_enabled: 1,
            });
        },

        openDrawer(server) {
            this.drawer = { open: true, server, busy: false, msg: '', ok: true, pass: '' };
        },

        initials(word) {
            return (word || 'MN').replace(/[^A-Za-z]/g, '').slice(0, 2).toUpperCase() || 'MN';
        },

        generateUsername() {
            const company = this.initials('{{ config("app.name", "minju") }}');
            const router = this.initials(this.form.name || this.form.host || 'rt');
            this.form.username = 'tnrsoftApi-' + company + '-' + router;
        },

        randomPassword() {
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%';
            let out = '';
            const buf = new Uint32Array(16);
            crypto.getRandomValues(buf);
            for (let i = 0; i < 16; i++) out += chars[buf[i] % chars.length];
            return out;
        },

        async saveServer() {
            this.modal.saving = true;
            this.modal.error = '';
            const url = this.modal.mode === 'add'
                ? '{{ route('admin.routers.store') }}'
                : '{{ url('admin') }}/routers/' + this.form.id;

            const { status, data } = await this.post(url, Object.assign({ _method: this.modal.mode === 'add' ? 'POST' : 'PUT' }, this.form));
            this.modal.saving = false;

            if (status < 400) {
                this.toast(data.message || (this.modal.mode === 'add' ? 'Server added.' : 'Server updated.'));
                this.modal.open = false;
                setTimeout(() => location.reload(), 700);
            } else {
                this.modal.error = data.message || Object.values(data.errors || {}).flat().join(' ') || 'Could not save server.';
            }
        },

        confirmBox(message) {
            return window.confirm(message);
        },

        async runAction(kind) {
            const s = this.drawer.server;
            if (!s) return;

            if (kind === 'dns-flush') {
                if (!this.confirmBox('Do you want to DNS flush?')) return;
            }
            if (kind === 'restart') {
                if (!this.confirmBox('Restart ' + s.name + '? The router will go offline briefly.')) return;
            }
            if (kind === 'sync') {
                if (!this.confirmBox('Sync all panel PPPoE users to ' + s.name + '? Usernames, passwords, packages and IPs will be matched.')) return;
            }
            if (kind === 'mac-bind') {
                if (!this.confirmBox('Bind IP + MAC for every PPPoE user on ' + s.name + '?')) return;
            }
            if (kind === 'password') {
                if (!this.drawer.pass) { this.setMsg('Enter a new API password first.', false); return; }
                if (!this.confirmBox('Change the API password on ' + s.name + '?')) return;
            }

            this.drawer.busy = true;
            this.drawer.msg = '';

            const base = '{{ url('admin') }}/routers/' + s.id;
            let res;

            switch (kind) {
                case 'status':
                    res = await this.post(base + '/test');
                    if (res.status < 400) {
                        const d = res.data;
                        const authOk = d.auth && d.auth.ok;
                        this.setMsg(
                            (authOk ? 'API connected.' : 'API not connected.') + ' ' +
                            (d.auth ? d.auth.message : (d.tcp ? d.tcp.message : d.message || '')) +
                            (d.response_ms !== null && d.response_ms !== undefined ? ' (' + d.response_ms + ' ms)' : ''),
                            !!authOk
                        );
                    } else {
                        this.setMsg(res.data.message || 'API not connected.', false);
                    }
                    this.drawer.busy = false;
                    return;
                case 'restart':
                    res = await this.post(base + '/reboot', { confirm: 1 });
                    break;
                case 'sync':
                    res = await this.post(base + '/sync-accounts');
                    break;
                case 'dns-flush':
                    res = await this.post(base + '/dns-flush', { confirm: 1 });
                    break;
                case 'password':
                    res = await this.post(base + '/api-password', { new_password: this.drawer.pass, confirm: 1 });
                    if (res.status < 400) this.drawer.pass = '';
                    break;
                case 'mac-bind':
                    res = await this.post(base + '/mac-bind-all');
                    break;
                case 'backup':
                    await this.downloadBackup(base);
                    this.drawer.busy = false;
                    return;
            }

            if (res) {
                const d = res.data || {};
                const ok = res.status < 400 && d.ok !== false;
                const msg = d.message
                    || (ok ? 'Done.' : 'Operation failed.')
                    || '';
                const extra = d.bound !== undefined
                    ? ` Bound ${d.bound}, skipped ${d.skipped ?? 0}${d.failed ? `, failed ${d.failed}` : ''}.`
                    : '';
                const counts = (d.success !== undefined)
                    ? ` Synced ${d.success} of ${d.total_records ?? d.success ?? 0}${d.failed ? `, ${d.failed} failed` : ''}.`
                    : '';
                this.setMsg(msg + extra + counts, ok);
            }

            this.drawer.busy = false;
        },

        async downloadBackup(base) {
            try {
                const res = await fetch(base + '/backup', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json' },
                });

                const type = res.headers.get('content-type') || '';
                if (!res.ok || type.includes('application/json')) {
                    const data = await res.json().catch(() => ({}));
                    this.setMsg(data.message || 'Backup failed.', false);
                    return;
                }

                const blob = await res.blob();
                const disp = res.headers.get('content-disposition') || '';
                const match = disp.match(/filename="?([^"]+)"?/);
                const name = match ? match[1] : 'mikrotik-backup.backup';

                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = name;
                document.body.appendChild(a);
                a.click();
                a.remove();
                setTimeout(() => URL.revokeObjectURL(a.href), 5000);

                this.setMsg('Backup downloaded: ' + name, true);
            } catch (e) {
                this.setMsg('Backup failed: ' + e.message, false);
            }
        },

        setMsg(text, ok) {
            this.drawer.msg = text;
            this.drawer.ok = ok;
            this.toast(text, ok);
        },
    };
}
</script>

<script>
document.addEventListener('minju-toast', (e) => {
    const el = document.getElementById('minju-toast');
    if (!el || !el._x_dataStack) return;
    const data = el._x_dataStack[0];
    data.text = e.detail.text;
    data.ok = e.detail.ok;
    data.show = true;
    clearTimeout(el._toastTimer);
    el._toastTimer = setTimeout(() => { data.show = false; }, 4000);
});
</script>
@endpush
