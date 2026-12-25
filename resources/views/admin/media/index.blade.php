@extends('layouts.app')
@section('title', 'FTP / TV Links')

@section('content')
@include('admin.partials._page-header', ['title' => 'FTP / TV Links', 'subtitle' => 'Manage FTP and Live TV links for customers'])

<div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
        <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100">All Links</h2>
        <button onclick="openModal()" class="px-4 py-2 bg-sky-600 text-white text-sm font-medium rounded-lg hover:bg-sky-700 flex items-center gap-2">
            <i data-lucide="plus" class="w-4 h-4"></i> Add Link
        </button>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-200 dark:border-gray-700 text-left text-gray-500 dark:text-gray-400">
                    <th class="px-5 py-3 font-medium">#</th>
                    <th class="px-5 py-3 font-medium">Type</th>
                    <th class="px-5 py-3 font-medium">Title</th>
                    <th class="px-5 py-3 font-medium">URL</th>
                    <th class="px-5 py-3 font-medium">Description</th>
                    <th class="px-5 py-3 font-medium">Sort</th>
                    <th class="px-5 py-3 font-medium">Status</th>
                    <th class="px-5 py-3 font-medium text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($links as $link)
                <tr class="border-b border-gray-100 dark:border-gray-700/50 hover:bg-gray-50 dark:hover:bg-gray-700/30">
                    <td class="px-5 py-3 text-gray-500 dark:text-gray-400">{{ $link->id }}</td>
                    <td class="px-5 py-3">
                        @if($link->type === 'ftp')
                            <span class="px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400">FTP</span>
                        @else
                            <span class="px-2 py-1 text-xs font-medium rounded-full bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-400">TV</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 font-medium text-gray-800 dark:text-gray-200">{{ $link->title }}</td>
                    <td class="px-5 py-3">
                        <a href="{{ $link->url }}" target="_blank" class="text-sky-600 hover:underline truncate max-w-[200px] inline-block">{{ $link->url }}</a>
                    </td>
                    <td class="px-5 py-3 text-gray-500 dark:text-gray-400 max-w-[200px] truncate">{{ $link->description ?? '—' }}</td>
                    <td class="px-5 py-3 text-gray-500 dark:text-gray-400">{{ $link->sort_order }}</td>
                    <td class="px-5 py-3">
                        <form method="POST" action="{{ route('admin.media-links.toggle', $link) }}" class="inline">
                            @csrf
                            <button type="submit" class="relative inline-flex h-5 w-9 items-center rounded-full transition-colors {{ $link->status ? 'bg-sky-600' : 'bg-gray-300 dark:bg-gray-600' }}">
                                <span class="inline-block h-3.5 w-3.5 transform rounded-full bg-white transition-transform {{ $link->status ? 'translate-x-5' : 'translate-x-1' }}"></span>
                            </button>
                        </form>
                    </td>
                    <td class="px-5 py-3 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <button onclick='openModal(@json($link))' class="p-1.5 rounded-lg text-gray-500 hover:text-sky-600 hover:bg-sky-50 dark:hover:bg-sky-900/20" title="Edit">
                                <i data-lucide="pencil" class="w-4 h-4"></i>
                            </button>
                            <form method="POST" action="{{ route('admin.media-links.destroy', $link) }}" class="inline" onsubmit="return confirm('Delete this link?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="p-1.5 rounded-lg text-gray-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20" title="Delete">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="px-5 py-10 text-center text-gray-400 dark:text-gray-500">No links found. Click "Add Link" to create one.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Add/Edit Modal --}}
<div id="linkModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black/60" onclick="closeModal()"></div>
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-md bg-slate-800 rounded-xl shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-700">
            <h3 id="modalTitle" class="text-base font-semibold text-white">Add Link</h3>
            <button onclick="closeModal()" class="text-slate-400 hover:text-white transition-colors">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form id="linkForm" method="POST" class="p-5 space-y-3.5">
            @csrf
            <input type="hidden" name="_method" id="formMethod" value="POST">
            <input type="hidden" name="id" id="formId" value="">

            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Type <span class="text-red-500">*</span></label>
                <select name="type" id="fieldType" required class="w-full rounded-lg bg-slate-900 border border-slate-500 text-white text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-colors">
                    <option value="ftp">FTP</option>
                    <option value="tv">TV</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Title <span class="text-red-500">*</span></label>
                <input type="text" name="title" id="fieldTitle" required placeholder="e.g. HBO Go / Local FTP" class="w-full rounded-lg bg-slate-900 border border-slate-500 text-white text-sm placeholder-slate-500 focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-colors">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">URL <span class="text-red-500">*</span></label>
                <input type="url" name="url" id="fieldUrl" required placeholder="https://example.com" class="w-full rounded-lg bg-slate-900 border border-slate-500 text-white text-sm placeholder-slate-500 focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-colors">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-300 mb-1.5">Description</label>
                <textarea name="description" id="fieldDesc" rows="3" placeholder="Optional short note" class="w-full rounded-lg bg-slate-900 border border-slate-500 text-white text-sm placeholder-slate-500 focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-colors resize-none"></textarea>
            </div>

            <div class="flex items-end gap-4">
                <div class="flex-1">
                    <label class="block text-sm font-medium text-slate-300 mb-1.5">Sort Order</label>
                    <input type="number" name="sort_order" id="fieldSort" value="0" min="0" class="w-full rounded-lg bg-slate-900 border border-slate-500 text-white text-sm focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-colors">
                </div>
                <div class="flex items-center gap-2 pb-1.5">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="hidden" name="status" value="0">
                        <input type="checkbox" name="status" id="fieldStatus" value="1" checked class="sr-only peer">
                        <div class="w-9 h-5 bg-slate-600 peer-checked:bg-sky-600 rounded-full peer-focus:ring-2 peer-focus:ring-sky-500 transition-colors"></div>
                        <span class="absolute left-1 top-0.5 w-4 h-4 bg-white rounded-full transition-transform peer-checked:translate-x-4"></span>
                    </label>
                    <span class="text-sm text-slate-300">Active</span>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-1">
                <button type="submit" class="px-5 py-2 bg-emerald-500 text-white text-sm font-medium rounded-lg hover:bg-emerald-600 transition-colors">Save</button>
                <button type="button" onclick="closeModal()" class="px-5 py-2 bg-red-500 text-white text-sm font-medium rounded-lg hover:bg-red-600 transition-colors">Cancel</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openModal(link) {
    const modal = document.getElementById('linkModal');
    const form = document.getElementById('linkForm');
    const title = document.getElementById('modalTitle');
    const method = document.getElementById('formMethod');

    if (link) {
        title.textContent = 'Edit Link';
        method.value = 'PUT';
        form.action = '{{ url("admin/media-links") }}/' + link.id;
        document.getElementById('fieldType').value = link.type;
        document.getElementById('fieldTitle').value = link.title;
        document.getElementById('fieldUrl').value = link.url;
        document.getElementById('fieldDesc').value = link.description || '';
        document.getElementById('fieldSort').value = link.sort_order;
        document.getElementById('fieldStatus').checked = link.status;
    } else {
        title.textContent = 'Add Link';
        method.value = 'POST';
        form.action = '{{ route("admin.media-links.store") }}';
        form.reset();
        document.getElementById('fieldSort').value = 0;
        document.getElementById('fieldStatus').checked = true;
    }

    modal.classList.remove('hidden');
}

function closeModal() {
    document.getElementById('linkModal').classList.add('hidden');
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});
</script>
@endpush
