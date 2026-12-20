@extends('layouts.app')
@section('title', 'Sub Zone List')

@section('content')
<div x-data="subZoneManager()" x-init="init()" x-cloak class="space-y-4">

    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-white">Sub Zone List</h1>
            <nav class="mt-1 flex items-center gap-2 text-xs text-slate-400" aria-label="Breadcrumb">
                <span>{{ config('app.name', 'MINJU ISP BILLING') }}</span>
                <i data-lucide="chevron-right" class="w-3 h-3"></i>
                <span>Sub Zone List</span>
            </nav>
        </div>
    </div>

    <div class="bg-slate-900/60 backdrop-blur-lg rounded-2xl border border-slate-700/50 overflow-hidden">

        {{-- Toolbar --}}
        <div class="p-4 flex flex-wrap items-center justify-between gap-3">
            <button type="button" @click="openAdd()"
                class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-white bg-rose-500 hover:bg-rose-600 rounded-lg shadow-lg shadow-rose-500/20 transition-colors">
                <i data-lucide="plus-circle" class="w-4 h-4"></i> Add Sub Zone
            </button>

            <div class="flex items-center gap-2">
                <button type="button" class="p-2.5 rounded-lg bg-emerald-500 text-white hover:bg-emerald-600 transition-colors" title="Settings">
                    <i data-lucide="settings" class="w-4 h-4"></i>
                </button>
                <button type="button" @click="importOpen = true"
                    class="px-4 py-2.5 text-sm font-semibold text-slate-300 bg-slate-700 hover:bg-slate-600 rounded-lg transition-colors">
                    Import
                </button>
                <a href="{{ route('admin.subzones.export') }}"
                    class="px-4 py-2.5 text-sm font-semibold text-slate-300 bg-slate-700 hover:bg-slate-600 rounded-lg transition-colors">
                    Export
                </a>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-800/60 text-slate-400 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="w-10 px-4 py-3"><input type="checkbox" class="rounded border-slate-600 bg-slate-800" onclick="document.querySelectorAll('.row-check').forEach(c => c.checked = this.checked)"></th>
                        <th class="text-left px-4 py-3 font-semibold">ID</th>
                        <th class="text-left px-4 py-3 font-semibold">Name</th>
                        <th class="text-left px-4 py-3 font-semibold">Zone</th>
                        <th class="text-right px-4 py-3 font-semibold">Users</th>
                        <th class="text-right px-4 py-3 font-semibold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/80 text-slate-300">
                    @forelse($subZones as $subZone)
                    <tr class="hover:bg-slate-800/40 transition-colors">
                        <td class="px-4 py-3"><input type="checkbox" class="row-check rounded border-slate-600 bg-slate-800"></td>
                        <td class="px-4 py-3 text-slate-400 font-mono">{{ $subZone->id }}</td>
                        <td class="px-4 py-3 font-medium text-white">{{ $subZone->name }}</td>
                        <td class="px-4 py-3 text-slate-400">{{ $subZone->zone->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" @click="showUsers({{ $subZone->id }}, '{{ $subZone->name }}')"
                                class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-cyan-500/15 text-cyan-400 hover:bg-cyan-500/25 transition-colors">
                                <i data-lucide="users" class="w-3.5 h-3.5"></i>
                                {{ $subZone->customers_count }}
                            </button>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                @php $editData = json_encode($subZone->only(['id','zone_id','name','name_bn','description'])); @endphp
                                <button type="button" @click="openEdit(JSON.parse($el.dataset.edit))"
                                    data-edit="{{ $editData }}"
                                    class="p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800" title="Edit">
                                    <i data-lucide="pencil" class="w-4 h-4"></i>
                                </button>
                                <form method="POST" action="{{ route('admin.subzones.destroy', $subZone) }}" class="inline"
                                    onsubmit="return confirm('Delete sub zone {{ $subZone->name }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-2 rounded-lg text-slate-400 hover:text-rose-400 hover:bg-slate-800" title="Delete">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-slate-500">No sub zones yet. Click <span class="text-rose-400 font-semibold">Add Sub Zone</span> to create one.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div class="px-4 py-3 border-t border-slate-700/50">
            {{ $subZones->links() }}
        </div>
    </div>

    {{-- ================= Add/Edit Sub Zone Modal ================= --}}
    <div x-show="modal.open" x-cloak x-transition.opacity class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" style="display:none">
        <div class="w-full max-w-md bg-slate-800 border border-slate-700 rounded-2xl shadow-2xl overflow-hidden" x-transition @click.outside="modal.open = false">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-700">
                <h3 class="text-lg font-bold text-white">Sub Zone</h3>
                <button type="button" @click="modal.open = false" class="p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-700">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form @submit.prevent="saveSubZone">
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-1.5">Zone <span class="text-rose-400">*</span></label>
                        <select x-model="form.zone_id" required
                            class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-500">
                            <option value="">Select Zone</option>
                            @foreach($zones as $zone)
                            <option value="{{ $zone->id }}">{{ $zone->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-1.5">Name <span class="text-rose-400">*</span></label>
                        <input type="text" x-model="form.name" required placeholder="Enter name"
                            class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-1.5">Bangla Name</label>
                        <input type="text" x-model="form.name_bn" placeholder="বাংলা নাম"
                            class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-300 mb-1.5">Description</label>
                        <textarea x-model="form.description" rows="2" placeholder="Optional description"
                            class="w-full px-4 py-2.5 rounded-lg bg-slate-900 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-cyan-500"></textarea>
                    </div>
                    <span x-show="modal.error" x-text="modal.error" class="text-sm text-rose-400"></span>
                </div>

                <div class="px-6 py-4 border-t border-slate-700 flex items-center justify-end gap-3">
                    <button type="button" @click="modal.open = false"
                        class="px-5 py-2.5 rounded-lg bg-rose-500 hover:bg-rose-600 text-white text-sm font-semibold transition-colors">Cancel</button>
                    <button type="submit" :disabled="modal.saving"
                        class="px-5 py-2.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-semibold disabled:opacity-60 transition-colors">
                        <span x-text="modal.saving ? 'Saving…' : 'Save'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ================= Users List Modal ================= --}}
    <div x-show="usersOpen" x-cloak x-transition.opacity class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" style="display:none">
        <div class="w-full max-w-2xl bg-slate-800 border border-slate-700 rounded-2xl shadow-2xl overflow-hidden" x-transition @click.outside="usersOpen = false">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-700">
                <h3 class="text-lg font-bold text-white">
                    <i data-lucide="users" class="w-5 h-5 inline mr-2 text-cyan-400"></i>
                    <span x-text="usersZoneName"></span> — Users
                </h3>
                <button type="button" @click="usersOpen = false" class="p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-700">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="max-h-[60vh] overflow-y-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-900/60 text-slate-400 text-xs uppercase sticky top-0">
                        <tr>
                            <th class="text-left px-4 py-3 font-semibold">Customer</th>
                            <th class="text-left px-4 py-3 font-semibold">Username</th>
                            <th class="text-left px-4 py-3 font-semibold">Phone</th>
                            <th class="text-left px-4 py-3 font-semibold">Status</th>
                            <th class="text-left px-4 py-3 font-semibold">Expiry</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        <template x-if="usersLoading">
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Loading…</td></tr>
                        </template>
                        <template x-if="!usersLoading && usersList.length === 0">
                            <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">No users in this sub zone.</td></tr>
                        </template>
                        <template x-if="!usersLoading && usersList.length > 0">
                            <tbody>
                                <template x-for="(u, i) in usersList" :key="u.id">
                                    <tr class="hover:bg-slate-800/40">
                                        <td class="px-4 py-3">
                                            <div class="font-medium text-white" x-text="u.full_name"></div>
                                            <div class="text-xs text-slate-400 font-mono" x-text="u.customer_id"></div>
                                        </td>
                                        <td class="px-4 py-3 text-slate-300 font-mono text-xs" x-text="u.pppoe_username"></td>
                                        <td class="px-4 py-3 text-slate-400 text-xs" x-text="u.phone_primary || '—'"></td>
                                        <td class="px-4 py-3">
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                                                :class="u.status === 'active' ? 'bg-emerald-500/15 text-emerald-400' : (u.status === 'expired' ? 'bg-rose-500/15 text-rose-400' : 'bg-slate-600/40 text-slate-400')"
                                                x-text="u.status"></span>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-400" x-text="u.expiration_date ? u.expiration_date.substring(0,10) : '—'"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ================= Import Modal ================= --}}
    <div x-show="importOpen" x-cloak x-transition.opacity class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" style="display:none">
        <div class="w-full max-w-md bg-slate-800 border border-slate-700 rounded-2xl shadow-2xl overflow-hidden" x-transition @click.outside="importOpen = false">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-700">
                <h3 class="text-lg font-bold text-white">Import Sub Zones</h3>
                <button type="button" @click="importOpen = false" class="p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-700">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form @submit.prevent="importSubZones">
                <div class="p-6 space-y-4">
                    <p class="text-sm text-slate-400">Upload an Excel (.xlsx/.xls) or CSV file with columns: <span class="text-cyan-400 font-mono">Name</span>, <span class="text-cyan-400 font-mono">Zone</span> (optional), <span class="text-cyan-400 font-mono">Bengali Name</span> (optional), <span class="text-cyan-400 font-mono">Description</span> (optional).</p>
                    <input type="file" x-ref="importFile" accept=".xlsx,.xls,.csv" required
                        class="w-full text-sm text-slate-400 file:mr-3 file:px-4 file:py-2 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-cyan-500 file:text-white hover:file:bg-cyan-600 file:cursor-pointer">
                    <span x-show="importError" x-text="importError" class="text-sm text-rose-400"></span>
                </div>
                <div class="px-6 py-4 border-t border-slate-700 flex items-center justify-end gap-3">
                    <button type="button" @click="importOpen = false"
                        class="px-5 py-2.5 rounded-lg bg-slate-700 hover:bg-slate-600 text-white text-sm font-semibold transition-colors">Cancel</button>
                    <button type="submit" :disabled="importing"
                        class="px-5 py-2.5 rounded-lg bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-semibold disabled:opacity-60 transition-colors">
                        <span x-text="importing ? 'Importing…' : 'Import'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

@push('scripts')
<script>
function subZoneManager() {
    return {
        modal: { open: false, mode: 'add', saving: false, error: '' },
        form: {},
        usersOpen: false,
        usersLoading: false,
        usersZoneName: '',
        usersList: [],
        importOpen: false,
        importing: false,
        importError: '',

        csrf() {
            return document.querySelector('meta[name=csrf-token]').content;
        },

        init() {
            window.lucide && lucide.createIcons();
        },

        toast(text, ok = true) {
            window.dispatchEvent(new CustomEvent('minju-toast', { detail: { text, ok } }));
        },

        openAdd() {
            this.modal = { open: true, mode: 'add', saving: false, error: '' };
            this.form = { zone_id: '', name: '', name_bn: '', description: '' };
        },

        openEdit(subZone) {
            this.modal = { open: true, mode: 'edit', saving: false, error: '' };
            this.form = { id: subZone.id, zone_id: subZone.zone_id || '', name: subZone.name, name_bn: subZone.name_bn || '', description: subZone.description || '' };
        },

        async saveSubZone() {
            this.modal.saving = true;
            this.modal.error = '';
            const isEdit = this.modal.mode === 'edit';
            const url = isEdit ? '{{ url("admin") }}/subzones/' + this.form.id : '{{ route("admin.subzones.store") }}';

            try {
                const res = await fetch(url, {
                    method: isEdit ? 'PUT' : 'POST',
                    headers: {
                        'X-CSRF-TOKEN': this.csrf(),
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(this.form),
                });
                const data = await res.json();
                this.modal.saving = false;

                if (res.ok && data.ok !== false) {
                    this.toast(data.message || 'Saved.');
                    this.modal.open = false;
                    setTimeout(() => location.reload(), 600);
                } else {
                    this.modal.error = data.message || Object.values(data.errors || {}).flat().join(' ') || 'Could not save.';
                }
            } catch (e) {
                this.modal.saving = false;
                this.modal.error = 'Error: ' + e.message;
            }
        },

        async showUsers(subZoneId, subZoneName) {
            this.usersOpen = true;
            this.usersLoading = true;
            this.usersZoneName = subZoneName;
            this.usersList = [];
            window.lucide && lucide.createIcons();

            try {
                const res = await fetch('{{ url("admin") }}/subzones/' + subZoneId + '/customers', {
                    headers: { 'Accept': 'application/json' },
                });
                const data = await res.json();
                this.usersList = data.customers || [];
            } catch (e) {
                this.usersList = [];
            }
            this.usersLoading = false;
        },

        async importSubZones() {
            this.importing = true;
            this.importError = '';
            const file = this.$refs.importFile.files[0];
            if (!file) { this.importing = false; return; }

            const fd = new FormData();
            fd.append('file', file);

            try {
                const res = await fetch('{{ route("admin.subzones.import") }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json' },
                    body: fd,
                });
                const data = await res.json();
                this.importing = false;

                if (res.ok && data.ok) {
                    this.toast(data.message || 'Imported.');
                    this.importOpen = false;
                    setTimeout(() => location.reload(), 600);
                } else {
                    this.importError = data.message || 'Import failed.';
                }
            } catch (e) {
                this.importing = false;
                this.importError = 'Error: ' + e.message;
            }
        },
    };
}
</script>
@endpush
@endsection