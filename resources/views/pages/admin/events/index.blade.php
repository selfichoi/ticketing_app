@extends('layouts.admin_layouts')

@section('title', 'Manajemen Event')

@section('content')
<div class="container mx-auto p-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center bg-white p-6 rounded-xl shadow-xs border border-gray-100 gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Manajemen Event</h2>
            <p class="text-sm text-gray-500">Kelola daftar event, tiket, kategori, dan detail event.</p>
        </div>
        <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
            <a href="{{ route('admin.events.export') }}" class="btn btn-outline btn-secondary w-full sm:w-auto">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                Export Excel
            </a>
            <a href="{{ route('admin.events.create') }}" class="btn btn-primary w-full sm:w-auto">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                Tambah Event
            </a>
        </div>
    </div>

    <!-- Alerts -->
    @if(session('error'))
        <div class="alert alert-error shadow-sm rounded-xl">
            <span>{{ session('error') }}</span>
        </div>
    @endif
    @if(session('success'))
        <div class="alert alert-success shadow-sm rounded-xl">
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning shadow-sm rounded-xl">
            <span>{{ session('warning') }}</span>
        </div>
    @endif

    <!-- Filter Form -->
    <div class="bg-white p-5 rounded-xl shadow-xs border border-gray-100">
        <form method="GET" action="{{ route('admin.events.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <!-- Search -->
            <div class="form-control w-full">
                <label class="label mb-1">
                    <span class="label-text font-medium text-xs text-gray-600">Pencarian</span>
                </label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari judul atau lokasi..." class="input input-bordered w-full" />
            </div>

            <!-- Kategori -->
            <div class="form-control w-full">
                <label class="label mb-1">
                    <span class="label-text font-medium text-xs text-gray-600">Kategori</span>
                </label>
                <select name="kategori_id" class="select select-bordered w-full">
                    <option value="">Semua Kategori</option>
                    @foreach(\App\Models\Kategori::all() as $kat)
                        <option value="{{ $kat->id }}" {{ request('kategori_id') == $kat->id ? 'selected' : '' }}>
                            {{ $kat->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Sort -->
            <div class="form-control w-full">
                <label class="label mb-1">
                    <span class="label-text font-medium text-xs text-gray-600">Urutkan Tanggal</span>
                </label>
                <select name="sort" class="select select-bordered w-full">
                    <option value="asc" {{ request('sort') == 'asc' ? 'selected' : '' }}>Terdekat (Ascending)</option>
                    <option value="desc" {{ request('sort') == 'desc' ? 'selected' : '' }}>Terjauh (Descending)</option>
                </select>
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-2 w-full">
                <button type="submit" class="btn btn-primary flex-1">Filter</button>
                <a href="{{ route('admin.events.index') }}" class="btn btn-outline flex-1">Reset</a>
            </div>
        </form>
    </div>

    <!-- Bulk Action Controls (Hidden by default) -->
    <div id="bulk-action-bar" class="hidden bg-blue-50 p-4 rounded-xl border border-blue-100 flex justify-between items-center transition-all duration-300">
        <span class="text-sm font-semibold text-blue-800" id="selected-count-label">0 Event Terpilih</span>
        <button type="button" class="btn btn-error btn-sm text-white" onclick="openBulkDeleteModal()">
            Hapus Terpilih
        </button>
    </div>

    <!-- Table Form for Bulk Delete -->
    <form method="POST" action="{{ route('admin.events.bulk-delete') }}" id="bulk-delete-form" class="bg-white rounded-xl shadow-xs border border-gray-100 overflow-hidden">
        @csrf
        <div class="overflow-x-auto">
            <table class="table table-zebra w-full">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100">
                        <th class="w-10 text-center">
                            <input type="checkbox" id="select-all-checkbox" class="checkbox checkbox-primary checkbox-xs" />
                        </th>
                        <th class="w-20">Gambar</th>
                        <th>Judul Event</th>
                        <th>Kategori</th>
                        <th>Tanggal & Waktu</th>
                        <th>Lokasi</th>
                        <th class="text-center">Status</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="text-center">
                                <input type="checkbox" name="ids[]" value="{{ $event->id }}" class="checkbox checkbox-primary checkbox-xs event-checkbox" onchange="updateBulkDeleteState()" />
                            </td>
                            <td>
                                <img src="{{ $event->image_url }}" alt="{{ $event->judul }}" class="w-16 h-16 object-cover rounded-lg border border-gray-100" />
                            </td>
                            <td>
                                <span class="font-semibold text-gray-800 block">{{ $event->judul }}</span>
                                <span class="text-xs text-gray-400">ID: {{ $event->id }}</span>
                            </td>
                            <td>
                                <span class="badge badge-outline">{{ $event->kategori->nama ?? '-' }}</span>
                            </td>
                            <td>
                                <span class="text-sm text-gray-700 font-medium block">{{ \Carbon\Carbon::parse($event->tanggal_waktu)->translatedFormat('d M Y') }}</span>
                                <span class="text-xs text-gray-400">{{ \Carbon\Carbon::parse($event->tanggal_waktu)->format('H:i') }} WIB</span>
                            </td>
                            <td class="max-w-xs truncate text-sm text-gray-600">
                                {{ $event->lokasiRef->nama_lokasi ?? $event->lokasi ?? '-' }}
                            </td>
                            <td class="text-center font-semibold">
                                @if($event->status === 'Upcoming')
                                    <span class="badge badge-info text-white text-xs px-2 py-1">{{ $event->status }}</span>
                                @elseif($event->status === 'Ongoing')
                                    <span class="badge badge-success text-white text-xs px-2 py-1">{{ $event->status }}</span>
                                @else
                                    <span class="badge badge-neutral text-xs px-2 py-1">{{ $event->status }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('events.show', $event) }}" target="_blank" class="btn btn-sm btn-ghost text-primary" title="Lihat Publik">
                                        View
                                    </a>
                                    <form method="POST" action="{{ route('admin.events.clone', $event) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline btn-secondary" title="Duplikat Event">
                                            Clone
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.events.edit', $event) }}" class="btn btn-sm btn-primary" title="Edit Event">
                                        Edit
                                    </a>
                                    <button type="button" class="btn btn-sm bg-red-500 hover:bg-red-600 text-white border-none" onclick="openDeleteEventModal({{ $event->id }}, '{{ addslashes($event->judul) }}')">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-10 text-gray-400">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-12 h-12 mx-auto mb-3 opacity-30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                                Tidak ada event yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        @if($events->hasPages())
            <div class="p-4 border-t border-gray-100 flex flex-col sm:flex-row justify-between items-center bg-gray-50/50 gap-4">
                <span class="text-xs text-gray-500">
                    Menampilkan {{ $events->firstItem() }} - {{ $events->lastItem() }} dari {{ $events->total() }} event
                </span>
                <div>
                    {{ $events->appends(request()->except('page'))->links() }}
                </div>
            </div>
        @endif
    </form>
</div>

<!-- Single Delete Confirm Modal -->
<dialog id="delete_event_modal" class="modal">
    <form method="POST" id="delete_event_form" class="modal-box">
        @csrf
        @method('DELETE')
        <h3 class="text-lg font-bold mb-2">Hapus Event</h3>
        <p class="text-sm text-gray-600">Apakah Anda yakin ingin menghapus event <strong id="delete_event_name" class="text-gray-800"></strong>?</p>
        <p class="text-xs text-red-500 mt-2">Peringatan: Semua data tiket terkait juga akan dihapus. Aksi ini tidak dapat dibatalkan.</p>
        <div class="modal-action">
            <button class="btn btn-error text-white" type="submit">Hapus</button>
            <button class="btn btn-ghost" onclick="delete_event_modal.close()" type="button">Batal</button>
        </div>
    </form>
</dialog>

<!-- Bulk Delete Confirm Modal -->
<dialog id="bulk_delete_modal" class="modal">
    <div class="modal-box">
        <h3 class="text-lg font-bold mb-2 text-error">Hapus Banyak Event</h3>
        <p class="text-sm text-gray-600">Apakah Anda yakin ingin menghapus semua event yang Anda pilih?</p>
        <p class="text-xs text-red-500 mt-2">Peringatan: Event yang memiliki penjualan tiket otomatis akan dilewati dan tidak dihapus. Event yang tidak memiliki penjualan akan dihapus beserta tiketnya secara permanen.</p>
        <div class="modal-action">
            <button class="btn btn-error text-white" onclick="submitBulkDelete()" type="button">Ya, Hapus Terpilih</button>
            <button class="btn btn-ghost" onclick="bulk_delete_modal.close()" type="button">Batal</button>
        </div>
    </div>
</dialog>

<script>
    // Single delete modal
    function openDeleteEventModal(id, title) {
        const form = document.getElementById('delete_event_form');
        document.getElementById('delete_event_name').innerText = title;
        form.action = `{{ url('/admin/events') }}/${id}`;
        delete_event_modal.showModal();
    }

    // Bulk Delete Handlers
    const selectAllCheckbox = document.getElementById('select-all-checkbox');
    const eventCheckboxes = document.querySelectorAll('.event-checkbox');
    const bulkActionBar = document.getElementById('bulk-action-bar');
    const selectedCountLabel = document.getElementById('selected-count-label');

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            eventCheckboxes.forEach(cb => cb.checked = selectAllCheckbox.checked);
            updateBulkDeleteState();
        });
    }

    function updateBulkDeleteState() {
        const checkedCount = document.querySelectorAll('.event-checkbox:checked').length;
        if (checkedCount > 0) {
            bulkActionBar.classList.remove('hidden');
            selectedCountLabel.innerText = `${checkedCount} Event Terpilih`;
        } else {
            bulkActionBar.classList.add('hidden');
        }
        
        // sync select all checkbox state
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = (checkedCount === eventCheckboxes.length && eventCheckboxes.length > 0);
        }
    }

    function openBulkDeleteModal() {
        bulk_delete_modal.showModal();
    }

    function submitBulkDelete() {
        document.getElementById('bulk-delete-form').submit();
    }
</script>
@endsection


