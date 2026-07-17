@extends('layouts.admin_layouts')

@section('title', 'Edit Event')

@section('content')
<!-- Cropper.js Stylesheet -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css" />

<div class="container mx-auto p-6 space-y-6">
    <!-- Back Button & Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <a href="{{ route('admin.events.index') }}" class="btn btn-outline btn-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-1"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            Kembali ke Daftar Event
        </a>
        <h2 class="text-2xl font-bold text-gray-800">Edit Event: {{ $event->judul }}</h2>
    </div>

    <!-- Warning Alert jika Event sudah memiliki penjualan -->
    @if($hasSales)
        <div class="alert alert-warning shadow-sm rounded-xl">
            <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
            <div>
                <span class="font-bold">Perhatian:</span> Event ini sudah memiliki penjualan tiket. Beberapa field seperti Tanggal & Waktu serta Tiket yang sudah terjual tidak dapat diubah atau dihapus.
            </div>
        </div>
    @endif

    <!-- Main Card -->
    <div class="card bg-white shadow-xs border border-gray-100 p-6 rounded-xl">
        <form method="POST" action="{{ route('admin.events.update', $event) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Form Validation Alert -->
            @if ($errors->any())
                <div class="alert alert-error shadow-sm rounded-xl mb-4">
                    <div>
                        <span class="font-bold">Terjadi kesalahan input:</span>
                        <ul class="list-disc list-inside text-xs mt-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <!-- Section 1: Detail Event -->
            <div class="border-b border-gray-100 pb-6">
                <h3 class="text-lg font-semibold text-gray-700 mb-4">1. Detail Event</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Judul Event -->
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">Judul Event</span>
                            <span class="text-red-500 font-bold">*</span>
                        </label>
                        <input type="text" name="judul" value="{{ old('judul', $event->judul) }}" placeholder="Contoh: Konser Dewa 19" class="input input-bordered w-full @error('judul') border-error @enderror" required>
                        @error('judul')
                            <p class="text-error text-xs">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Kategori -->
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">Kategori</span>
                            <span class="text-red-500 font-bold">*</span>
                        </label>
                        <select name="kategori_id" class="select select-bordered w-full @error('kategori_id') border-error @enderror" required>
                            @foreach($kategoris as $kat)
                                <option value="{{ $kat->id }}" {{ old('kategori_id', $event->kategori_id) == $kat->id ? 'selected' : '' }}>{{ $kat->nama }}</option>
                            @endforeach
                        </select>
                        @error('kategori_id')
                            <p class="text-error text-xs">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Lokasi (dropdown dari tabel lokasis) -->
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">Lokasi</span>
                            <span class="text-red-500 font-bold">*</span>
                        </label>
                        <select name="lokasi_id" class="select select-bordered w-full @error('lokasi_id') border-error @enderror" required>
                            <option value="" disabled>Pilih Lokasi</option>
                            @foreach($lokasis as $lok)
                                <option value="{{ $lok->id }}" {{ old('lokasi_id', $event->lokasi_id) == $lok->id ? 'selected' : '' }}>
                                    {{ $lok->nama_lokasi }}
                                </option>
                            @endforeach
                        </select>
                        @error('lokasi_id')
                            <p class="text-error text-xs">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Tanggal & Waktu -->
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">Tanggal & Waktu</span>
                            @if($hasSales)
                                <span class="text-warning font-semibold text-xs">(Tidak dapat diubah karena tiket sudah terjual)</span>
                            @else
                                <span class="text-red-500 font-bold">*</span>
                            @endif
                        </label>
                        @if($hasSales)
                            <input type="datetime-local" name="tanggal_waktu" value="{{ old('tanggal_waktu', $event->tanggal_waktu->format('Y-m-d\TH:i')) }}" class="input input-bordered w-full bg-gray-50 text-gray-500 cursor-not-allowed" readonly>
                        @else
                            <input type="datetime-local" name="tanggal_waktu" value="{{ old('tanggal_waktu', $event->tanggal_waktu->format('Y-m-d\TH:i')) }}" class="input input-bordered w-full @error('tanggal_waktu') border-error @enderror" required>
                        @endif
                        @error('tanggal_waktu')
                            <p class="text-error text-xs">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Gambar File Input dengan Crop -->
                    <div class="space-y-2 md:col-span-2">
                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">Gambar Event</span>
                            <span class="text-gray-400 text-xs">(Maksimal 2MB, JPG/JPEG/PNG | Fitur crop 16:9 aktif | Kosongkan jika tidak ingin mengubah gambar)</span>
                        </label>
                        <input type="file" id="gambar-input" accept="image/*" class="file-input file-input-bordered w-full">
                        <input type="hidden" name="cropped_gambar" id="cropped_gambar">
                        @error('gambar')
                            <p class="text-error text-xs">{{ $message }}</p>
                        @enderror
                        
                        <!-- Current Image Display -->
                        <div class="mt-4 flex flex-col sm:flex-row gap-6 items-start">
                            <div>
                                <span class="text-xs text-gray-500 block mb-2">Gambar Saat Ini:</span>
                                <img src="{{ $event->image_url }}" alt="{{ $event->judul }}" class="w-64 h-36 object-cover rounded-lg border border-gray-200">
                            </div>
                            
                            <!-- New Image Preview Container -->
                            <div id="preview-container" class="hidden">
                                <span class="text-xs text-gray-500 block mb-2">Preview Gambar Baru Terpotong (16:9):</span>
                                <img id="preview-image" src="#" alt="Preview" class="w-64 h-36 object-cover rounded-lg border border-gray-200">
                            </div>
                        </div>
                    </div>

                    <!-- Deskripsi (Span 2 Columns) -->
                    <div class="space-y-2 md:col-span-2">
                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">Deskripsi Event</span>
                            <span class="text-red-500 font-bold">*</span>
                        </label>
                        <textarea name="deskripsi" rows="5" class="textarea textarea-bordered w-full @error('deskripsi') textarea-error @enderror" required>{{ old('deskripsi', $event->deskripsi) }}</textarea>
                        @error('deskripsi')
                            <p class="text-error text-xs">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Section 2: Pembuatan Tiket -->
            <div class="pb-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-700">2. Tiket Event</h3>
                    <button type="button" id="add-ticket-btn" class="btn btn-sm btn-outline btn-primary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-1"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        Tambah Tiket
                    </button>
                </div>

                @php
                    $tickets = old('tikets');
                    if (is_null($tickets)) {
                        $tickets = $event->tikets->map(function($t) {
                            return [
                                'id' => $t->id,
                                'tipe' => $t->tipe,
                                'harga' => $t->harga,
                                'stok' => $t->stok,
                                'has_sales' => $t->detailOrders()->exists()
                            ];
                        })->toArray();
                    } else {
                        foreach ($tickets as $idx => &$t) {
                            if (!empty($t['id'])) {
                                $dbTicket = \App\Models\Tiket::find($t['id']);
                                $t['has_sales'] = $dbTicket ? $dbTicket->detailOrders()->exists() : false;
                            } else {
                                $t['has_sales'] = false;
                            }
                        }
                    }
                @endphp

                <!-- Container untuk dynamic ticket cards -->
                <div id="tickets-container" class="space-y-4">
                    @foreach($tickets as $index => $t)
                        <div class="card bg-gray-50/50 border border-gray-150 p-5 rounded-xl relative ticket-card" id="ticket-card-{{ $index }}">
                            <!-- Hidden Input for ID -->
                            @if(!empty($t['id']))
                                <input type="hidden" name="tikets[{{ $index }}][id]" value="{{ $t['id'] }}">
                            @endif

                            <div class="flex justify-between items-center mb-3">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-sm text-gray-700">Tiket #{{ $index + 1 }}</span>
                                    @if(!empty($t['has_sales']))
                                        <span class="badge badge-success text-white text-xs">Sudah Terjual</span>
                                    @endif
                                </div>
                                
                                @if(empty($t['has_sales']))
                                    <button type="button" class="btn btn-xs btn-error text-white remove-ticket-btn" onclick="removeTicketCard({{ $index }})">
                                        Hapus
                                    </button>
                                @else
                                    <button type="button" class="btn btn-xs btn-outline btn-disabled" disabled>
                                        Tidak Bisa Dihapus
                                    </button>
                                @endif
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <!-- Tipe Tiket -->
                                <div class="space-y-2">
                                    <label class="block">
                                        <span class="text-sm font-medium text-gray-700">Tipe Tiket</span>
                                        <span class="text-red-500 font-bold">*</span>
                                    </label>
                                    <select name="tikets[{{ $index }}][tipe]" class="select select-bordered w-full" required>
                                        <option value="reguler" {{ ($t['tipe'] ?? '') == 'reguler' ? 'selected' : '' }}>Reguler</option>
                                        <option value="premium" {{ ($t['tipe'] ?? '') == 'premium' ? 'selected' : '' }}>Premium</option>
                                    </select>
                                </div>
                                <!-- Harga -->
                                <div class="space-y-2">
                                    <label class="block">
                                        <span class="text-sm font-medium text-gray-700">Harga (Rp)</span>
                                        <span class="text-red-500 font-bold">*</span>
                                    </label>
                                    <input type="number" name="tikets[{{ $index }}][harga]" value="{{ $t['harga'] ?? '' }}" min="0" class="input input-bordered w-full" placeholder="Contoh: 150000" required>
                                </div>
                                <!-- Stok -->
                                <div class="space-y-2">
                                    <label class="block">
                                        <span class="text-sm font-medium text-gray-700">Stok</span>
                                        <span class="text-red-500 font-bold">*</span>
                                    </label>
                                    <input type="number" name="tikets[{{ $index }}][stok]" value="{{ $t['stok'] ?? '' }}" min="0" class="input input-bordered w-full" placeholder="Contoh: 200" required>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end gap-3 border-t border-gray-100 pt-6">
                <a href="{{ route('admin.events.index') }}" class="btn btn-ghost">Batal</a>
                <button type="submit" class="btn btn-primary px-8">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Cropper Modal -->
<dialog id="cropper_modal" class="modal">
    <div class="modal-box max-w-2xl bg-white p-6 rounded-xl">
        <h3 class="text-lg font-bold mb-4 text-gray-800">Potong Gambar Event (16:9)</h3>
        <div class="max-h-96 overflow-hidden flex justify-center bg-gray-100 rounded-lg p-2">
            <img id="cropper-image" src="#" class="max-w-full block" style="max-height: 350px;">
        </div>
        <div class="modal-action">
            <button class="btn btn-primary px-6" type="button" id="crop-button">Potong & Simpan</button>
            <button class="btn btn-ghost" onclick="cancelCropping()" type="button">Batal</button>
        </div>
    </div>
</dialog>

<!-- Cropper.js Script -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
<script>
    // JS for dynamic ticket form
    let ticketIndex = {{ count($tickets) }};

    document.getElementById('add-ticket-btn').addEventListener('click', function() {
        addTicketCard();
    });

    function addTicketCard(tipe = 'reguler', harga = '', stok = '') {
        const container = document.getElementById('tickets-container');
        const index = ticketIndex++;
        const cardHtml = `
            <div class="card bg-gray-50/50 border border-gray-150 p-5 rounded-xl relative ticket-card" id="ticket-card-${index}">
                <div class="flex justify-between items-center mb-3">
                    <span class="font-bold text-sm text-gray-700">Tiket #${index + 1}</span>
                    <button type="button" class="btn btn-xs btn-error text-white remove-ticket-btn" onclick="removeTicketCard(${index})">
                        Hapus
                    </button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">Tipe Tiket</span>
                            <span class="text-red-500 font-bold">*</span>
                        </label>
                        <select name="tikets[${index}][tipe]" class="select select-bordered w-full" required>
                            <option value="reguler">Reguler</option>
                            <option value="premium">Premium</option>
                        </select>
                    </div>
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">Harga (Rp)</span>
                            <span class="text-red-500 font-bold">*</span>
                        </label>
                        <input type="number" name="tikets[${index}][harga]" min="0" class="input input-bordered w-full" placeholder="Contoh: 150000" required>
                    </div>
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium text-gray-700">Stok</span>
                            <span class="text-red-500 font-bold">*</span>
                        </label>
                        <input type="number" name="tikets[${index}][stok]" min="0" class="input input-bordered w-full" placeholder="Contoh: 200" required>
                    </div>
                </div>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', cardHtml);
        updateRemoveButtons();
    }

    function removeTicketCard(index) {
        const card = document.getElementById(`ticket-card-${index}`);
        if (card) {
            card.remove();
            updateRemoveButtons();
            reorderTicketNumbers();
        }
    }

    function updateRemoveButtons() {
        const cards = document.querySelectorAll('.ticket-card');
        const removeButtons = document.querySelectorAll('.remove-ticket-btn');
        if (cards.length <= 1) {
            removeButtons.forEach(btn => btn.style.display = 'none');
        } else {
            removeButtons.forEach(btn => btn.style.display = 'inline-flex');
        }
    }

    function reorderTicketNumbers() {
        const cards = document.querySelectorAll('.ticket-card');
        cards.forEach((card, index) => {
            const label = card.querySelector('span.font-bold');
            if (label) {
                label.innerText = `Tiket #${index + 1}`;
            }
        });
    }

    // Image cropping JS
    let cropper;
    const gambarInput = document.getElementById('gambar-input');
    const cropperImage = document.getElementById('cropper-image');
    const cropperModal = document.getElementById('cropper_modal');
    const cropButton = document.getElementById('crop-button');
    const croppedGambarInput = document.getElementById('cropped_gambar');
    const previewContainer = document.getElementById('preview-container');
    const previewImage = document.getElementById('preview-image');

    gambarInput.addEventListener('change', function(event) {
        const files = event.target.files;
        if (files && files.length > 0) {
            const file = files[0];
            
            // Validate file size (max 2MB)
            if (file.size > 2048 * 1024) {
                alert('Ukuran file maksimal 2MB.');
                gambarInput.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                cropperImage.src = e.target.result;
                cropperModal.showModal();
                
                // Initialize cropper
                if (cropper) {
                    cropper.destroy();
                }
                cropper = new Cropper(cropperImage, {
                    aspectRatio: 16 / 9,
                    viewMode: 2,
                    dragMode: 'move',
                    background: false,
                    autoCropArea: 1,
                    responsive: true,
                });
            };
            reader.readAsDataURL(file);
        }
    });

    cropButton.addEventListener('click', function() {
        if (cropper) {
            const canvas = cropper.getCroppedCanvas({
                width: 800,
                height: 450, // 16:9
            });
            
            const base64Data = canvas.toDataURL('image/jpeg', 0.9);
            croppedGambarInput.value = base64Data;
            
            previewImage.src = base64Data;
            previewContainer.parentElement.classList.remove('hidden'); // Show container block
            previewContainer.classList.remove('hidden');
            
            cropperModal.close();
            cropper.destroy();
            cropper = null;
        }
    });

    function cancelCropping() {
        cropperModal.close();
        gambarInput.value = '';
        if (cropper) {
            cropper.destroy();
            cropper = null;
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        updateRemoveButtons();
    });
</script>
@endsection
