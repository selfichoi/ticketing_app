@extends('layouts.admin_layouts')

@section('title', 'Manajemen Lokasi')

@section('content')
<div class="container mx-auto p-6 space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center bg-white p-6 rounded-xl shadow-xs border border-gray-100 gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-800">Manajemen Lokasi</h2>
            <p class="text-sm text-gray-500">Kelola daftar lokasi event. Tombol Hapus menggunakan mekanisme <strong>Soft Delete</strong>.</p>
        </div>
        <a href="{{ route('admin.lokasi.create') }}" class="btn btn-primary w-full sm:w-auto">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            Tambah Lokasi
        </a>
    </div>

    <!-- Alerts -->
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
    @if(session('error'))
        <div class="alert alert-error shadow-sm rounded-xl">
            <span>{{ session('error') }}</span>
        </div>
    @endif


    <!-- Table -->
    <div class="bg-white rounded-xl shadow-xs border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table table-zebra w-full">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100">
                        <th class="w-16 text-center">No</th>
                        <th>Nama Lokasi</th>
                        <th class="text-center">Status Aktif</th>
                        <th class="text-center">Digunakan oleh Event</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($lokasis as $index => $lokasi)
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="text-center font-mono text-sm text-gray-500">
                                {{ $lokasis->firstItem() + $index }}
                            </td>
                            <td>
                                <span class="font-semibold text-gray-800">{{ $lokasi->nama_lokasi }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge badge-success text-white text-xs px-3">Aktif</span>
                            </td>
                            <td class="text-center">
                                <span class="badge badge-outline">{{ $lokasi->events()->count() }} Event</span>
                            </td>
                            <td>
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.lokasi.edit', $lokasi) }}" class="btn btn-sm btn-primary">
                                        Edit
                                    </a>
                                    <button type="button"
                                            class="btn btn-sm bg-red-500 hover:bg-red-600 text-white border-none"
                                            onclick="openSoftDeleteModal({{ $lokasi->id }}, '{{ addslashes($lokasi->nama_lokasi) }}')">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-10 text-gray-400">
                                Belum ada data lokasi. Silakan tambah lokasi baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($lokasis->hasPages())
            <div class="p-4 border-t border-gray-100 flex flex-col sm:flex-row justify-between items-center bg-gray-50/50 gap-4">
                <span class="text-xs text-gray-500">
                    Menampilkan {{ $lokasis->firstItem() }} - {{ $lokasis->lastItem() }} dari {{ $lokasis->total() }} lokasi
                </span>
                <div>{{ $lokasis->links() }}</div>
            </div>
        @endif
    </div>
</div>

<!-- Soft Delete Confirm Modal -->
<dialog id="soft_delete_modal" class="modal">
    <div class="modal-box">
        <h3 class="text-lg font-bold mb-2">Hapus Lokasi</h3>
        <p class="text-sm text-gray-600">Apakah Anda yakin ingin menghapus lokasi <strong id="soft_delete_name" class="text-gray-800"></strong>?</p>
        <div class="modal-action">
            <form method="POST" id="soft_delete_form">
                @csrf
                @method('DELETE')
                <button class="btn btn-error text-white" type="submit">Hapus</button>
            </form>
            <button class="btn btn-ghost" onclick="soft_delete_modal.close()" type="button">Batal</button>
        </div>
    </div>
</dialog>

<script>
    function openSoftDeleteModal(id, name) {
        document.getElementById('soft_delete_name').innerText = name;
        document.getElementById('soft_delete_form').action = `/admin/lokasi/${id}`;
        soft_delete_modal.showModal();
    }
</script>
@endsection
