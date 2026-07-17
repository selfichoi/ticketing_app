<?php

namespace App\Http\Controllers;

use App\Models\Lokasi;
use Illuminate\Http\Request;

class LokasiFrontendController extends Controller
{
    /**
     * Tampilkan daftar semua lokasi (termasuk yang tidak aktif).
     * Soft delete hanya mengubah 'aktif' = 'N', data tetap ada di DB.
     */

    public function index()
    {
        // Hanya tampilkan lokasi yang aktif (aktif = 'Y')
        // Data yang di-soft-delete (aktif = 'N') TIDAK tampil di tabel,
        // tapi tetap tersimpan di database (tidak benar-benar dihapus)
        $lokasis = Lokasi::where('aktif', 'Y')->orderBy('id')->paginate(10);
        return view('pages.admin.lokasi.index', compact('lokasis'));
    }

    /**
     * Tampilkan form tambah lokasi baru.
     */
    public function create()
    {
        return view('pages.admin.lokasi.create');
    }

    /**
     * Simpan lokasi baru ke database.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama_lokasi' => 'required|string|max:255',
            'aktif'       => 'nullable|in:Y,N',
        ], [
            'nama_lokasi.required' => 'Nama lokasi wajib diisi.',
            'nama_lokasi.max'      => 'Nama lokasi maksimal 255 karakter.',
        ]);

        Lokasi::create([
            'nama_lokasi' => $request->nama_lokasi,
            'aktif'       => $request->aktif ?? 'Y',
        ]);

        return redirect()->route('admin.lokasi.index')
                         ->with('success', 'Lokasi berhasil ditambahkan.');
    }

    /**
     * Tampilkan form edit lokasi.
     */
    public function edit(Lokasi $lokasi)
    {
        return view('pages.admin.lokasi.edit', compact('lokasi'));
    }

    /**
     * Update data lokasi.
     */
    public function update(Request $request, Lokasi $lokasi)
    {
        $request->validate([
            'nama_lokasi' => 'required|string|max:255',
            'aktif'       => 'nullable|in:Y,N',
        ], [
            'nama_lokasi.required' => 'Nama lokasi wajib diisi.',
            'nama_lokasi.max'      => 'Nama lokasi maksimal 255 karakter.',
        ]);

        $lokasi->update([
            'nama_lokasi' => $request->nama_lokasi,
            'aktif'       => $request->aktif ?? 'Y',
        ]);

        return redirect()->route('admin.lokasi.index')
                         ->with('success', 'Lokasi berhasil diperbarui.');
    }

    /**
     * Soft Delete: ubah aktif = 'N', data TIDAK dihapus dari database.
     */
    public function destroy(Lokasi $lokasi)
    {
        // Cek apakah ada event aktif yang masih menggunakan lokasi ini
        $eventCount = $lokasi->events()->count();
        if ($eventCount > 0) {
            return redirect()->route('admin.lokasi.index')
                             ->with('error', "Lokasi tidak dapat dinonaktifkan karena masih digunakan oleh {$eventCount} event.");
        }

        $lokasi->update(['aktif' => 'N']);

        return redirect()->route('admin.lokasi.index')
                         ->with('warning', "Lokasi '{$lokasi->nama_lokasi}' berhasil dinonaktifkan (Soft Delete). Data tetap tersimpan di database.");
    }

    /**
     * Aktifkan kembali lokasi yang sudah di-soft-delete. 
     */
    public function restore(Lokasi $lokasi)
    {
        $lokasi->update(['aktif' => 'Y']);

        return redirect()->route('admin.lokasi.index')
                         ->with('success', "Lokasi '{$lokasi->nama_lokasi}' berhasil diaktifkan kembali.");
    }
}

