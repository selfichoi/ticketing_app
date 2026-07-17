@extends('layouts.admin_layouts')

@section('title', 'Edit Lokasi')

@section('content')
<div class="container mx-auto p-6 space-y-6">
    <div class="flex justify-between items-center">
        <a href="{{ route('admin.lokasi.index') }}" class="btn btn-outline btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-1"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            Kembali ke Daftar Lokasi
        </a>
        <h2 class="text-2xl font-bold text-gray-800">Edit Lokasi</h2>
    </div>

    <div class="card bg-white shadow-xs border border-gray-100 p-6 rounded-xl max-w-lg">
        <form method="POST" action="{{ route('admin.lokasi.update', $lokasi) }}" class="space-y-5">
            @csrf
            @method('PUT')

            @if($errors->any())
                <div class="alert alert-error rounded-xl text-sm">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Nama Lokasi -->
            <div class="space-y-2">
                <label class="block">
                    <span class="text-sm font-medium text-gray-700">Nama Lokasi <span class="text-red-500">*</span></span>
                </label>
                <input type="text" name="nama_lokasi" value="{{ old('nama_lokasi', $lokasi->nama_lokasi) }}"
                       class="input input-bordered w-full @error('nama_lokasi') border-error @enderror" required>
                @error('nama_lokasi')
                    <p class="text-error text-xs">{{ $message }}</p>
                @enderror
            </div>

            <!-- Status Aktif -->
            <div class="space-y-2">
                <label class="block">
                    <span class="text-sm font-medium text-gray-700">Status</span>
                </label>
                <select name="aktif" class="select select-bordered w-full">
                    <option value="Y" {{ old('aktif', $lokasi->aktif) === 'Y' ? 'selected' : '' }}>Aktif</option>
                    <option value="N" {{ old('aktif', $lokasi->aktif) === 'N' ? 'selected' : '' }}>Tidak Aktif</option>
                </select>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
                <a href="{{ route('admin.lokasi.index') }}" class="btn btn-ghost">Batal</a>
                <button type="submit" class="btn btn-primary px-8">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection
