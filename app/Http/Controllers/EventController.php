<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Models\Tiket;
use App\Http\Requests\EventFormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Carbon;

class EventController extends Controller
{
    /**
     * Task 4.1: EventController - Index Method
     * Display a listing of events with filters, search, sorting, and pagination.
     */
    public function index(Request $request)
    {
        $query = Event::with(['kategori', 'tikets']);

        // Filter by kategori_id
        if ($request->has('kategori_id') && $request->kategori_id != '') {
            $query->where('kategori_id', $request->kategori_id);
        }

        // Search by judul atau lokasi
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                  ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        // Sort by tanggal_waktu (default: asc)
        $sort = $request->get('sort', 'asc');
        $query->orderBy('tanggal_waktu', $sort);

        // Paginate dengan 10 items per page
        $events = $query->paginate(10);

        return view('pages.admin.events.index', compact('events'));
    }

    /**
     * Task 4.2.1: EventController - Create View
     */
    public function create()
    {
        $kategoris = Kategori::all();
        $lokasis = Lokasi::aktif()->orderBy('nama_lokasi')->get();
        return view('pages.admin.events.create', compact('kategoris', 'lokasis'));
    }

    /**
     * Task 4.2.2: EventController - Store New Event
     */
    public function store(EventFormRequest $request)
    {
        $data = $request->validated();

        // Handle image upload
        if ($request->filled('cropped_gambar')) {
            $base64Image = $request->input('cropped_gambar');
            $image_parts = explode(";base64,", $base64Image);
            $image_type_aux = explode("image/", $image_parts[0]);
            $image_type = $image_type_aux[1] ?? 'png';
            $image_base64 = base64_decode($image_parts[1]);
            $fileName = 'events/' . uniqid() . '.' . $image_type;
            Storage::disk('public')->put($fileName, $image_base64);
            $data['gambar'] = $fileName;
        } elseif ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('events', 'public');
        } else {
            $data['gambar'] = 'konser.jpg';
        }

        // Assosiate authenticated user (admin)
        $data['user_id'] = auth()->id();

        // Create event
        $event = Event::create($data);

        // Create tickets (loop through request tikets)
        if (!empty($data['tikets'])) {
            foreach ($data['tikets'] as $tiketData) {
                $event->tikets()->create($tiketData);
            }
        }

        return redirect()->route('admin.events.index')->with('success', 'Event berhasil dibuat.');
    }

    /**
     * Task 4.3.1: EventController - Edit View
     */
    public function edit(Event $event)
    {
        $event->load(['kategori', 'tikets']);
        $kategoris = Kategori::all();
        $lokasis = Lokasi::aktif()->orderBy('nama_lokasi')->get();
        $hasSales = $event->hasSales();

        return view('pages.admin.events.edit', compact('event', 'kategoris', 'lokasis', 'hasSales'));
    }

    /**
     * Task 4.3.2: EventController - Update Event
     */
    public function update(EventFormRequest $request, Event $event)
    {
        $data = $request->validated();
        $hasSales = $event->hasSales();

        $oldDate = Carbon::parse($event->tanggal_waktu);
        $newDate = Carbon::parse($data['tanggal_waktu']);

        // Jika event sudah terjual (hasSales()), tampilkan error jika tanggal_waktu berubah
        if ($hasSales) {
            if (!$oldDate->equalTo($newDate)) {
                return redirect()->back()->withErrors([
                    'tanggal_waktu' => 'Tanggal dan waktu event tidak dapat diubah karena tiket sudah terjual.'
                ])->withInput();
            }
        } else {
            // Log history jika tanggal berubah (karena belum terjual)
            if (!$oldDate->equalTo($newDate)) {
                $oldStatus = $event->status;
                
                // Temp update to calculate new status
                $event->tanggal_waktu = $newDate;
                $newStatus = $event->status;
                $event->tanggal_waktu = $oldDate; // reset back

                \App\Models\EventStatusHistory::create([
                    'event_id' => $event->id,
                    'status_sebelumnya' => $oldStatus,
                    'status_baru' => $newStatus,
                    'tanggal_waktu_sebelumnya' => $oldDate,
                    'tanggal_waktu_baru' => $newDate,
                    'user_id' => auth()->id()
                ]);
            }
        }

        // Handle image update (hapus old image jika ada dan bukan default)
        if ($request->filled('cropped_gambar')) {
            if ($event->gambar && $event->gambar !== 'konser.jpg') {
                Storage::disk('public')->delete($event->gambar);
            }
            $base64Image = $request->input('cropped_gambar');
            $image_parts = explode(";base64,", $base64Image);
            $image_type_aux = explode("image/", $image_parts[0]);
            $image_type = $image_type_aux[1] ?? 'png';
            $image_base64 = base64_decode($image_parts[1]);
            $fileName = 'events/' . uniqid() . '.' . $image_type;
            Storage::disk('public')->put($fileName, $image_base64);
            $data['gambar'] = $fileName;
        } elseif ($request->hasFile('gambar')) {
            if ($event->gambar && $event->gambar !== 'konser.jpg') {
                Storage::disk('public')->delete($event->gambar);
            }
            $data['gambar'] = $request->file('gambar')->store('events', 'public');
        }

        // Update event data
        $event->update($data);

        // Handle tickets
        if (!empty($data['tikets'])) {
            $inputTicketIds = collect($data['tikets'])->pluck('id')->filter()->toArray();

            // Delete removed tickets (hanya jika belum ada penjualan)
            if (!$hasSales) {
                $event->tikets()->whereNotIn('id', $inputTicketIds)->delete();
            }

            // Update existing tickets or create new ones
            foreach ($data['tikets'] as $tiketData) {
                if (!empty($tiketData['id'])) {
                    $event->tikets()->where('id', $tiketData['id'])->update([
                        'tipe' => $tiketData['tipe'],
                        'harga' => $tiketData['harga'],
                        'stok' => $tiketData['stok'],
                    ]);
                } else {
                    $event->tikets()->create([
                        'tipe' => $tiketData['tipe'],
                        'harga' => $tiketData['harga'],
                        'stok' => $tiketData['stok'],
                    ]);
                }
            }
        }

        return redirect()->route('admin.events.index')->with('success', 'Event berhasil diperbarui.');
    }

    /**
     * Task 4.4: EventController - Destroy
     */
    public function destroy(Event $event)
    {
        // Cek apakah event memiliki penjualan
        if ($event->hasSales()) {
            return redirect()->back()->with('error', 'Event tidak dapat dihapus karena sudah memiliki penjualan.');
        }

        // Hapus image dari storage jika bukan default
        if ($event->gambar && $event->gambar !== 'konser.jpg') {
            Storage::disk('public')->delete($event->gambar);
        }

        // Delete event (tickets akan terhapus via cascade)
        $event->delete();

        return redirect()->route('admin.events.index')->with('success', 'Event berhasil dihapus.');
    }

    /**
     * Task 4.5: EventController - Show (Public)
     */
    public function show(Event $event)
    {
        // Load the event with its relationships
        $event->load(['kategori', 'tikets']);

        // Related events (kategori sama, tanggal > now, max 4 events, exclude current event)
        $relatedEvents = Event::with('tikets')->where('kategori_id', $event->kategori_id)
            ->where('id', '!=', $event->id)
            ->where('tanggal_waktu', '>', Carbon::now())
            ->take(4)
            ->get();

        return view('events.show', [
            'event' => $event,
            'relatedEvents' => $relatedEvents,
        ]);
    }

    /**
     * Challenge 4: Clone Event
     * Duplikat data event beserta tiket-tiketnya.
     */
    public function clone(Event $event)
    {
        // Replicate basic event attributes
        $newEvent = $event->replicate();
        $newEvent->judul = $event->judul . ' (Copy)';
        
        // Handle image replication
        if ($event->gambar && $event->gambar !== 'konser.jpg') {
            $extension = pathinfo($event->gambar, PATHINFO_EXTENSION);
            $newPath = 'events/' . uniqid() . '.' . $extension;
            if (Storage::disk('public')->exists($event->gambar)) {
                Storage::disk('public')->copy($event->gambar, $newPath);
                $newEvent->gambar = $newPath;
            }
        }
        
        $newEvent->save();
        
        // Clone related tickets
        foreach ($event->tikets as $tiket) {
            $newEvent->tikets()->create([
                'tipe' => $tiket->tipe,
                'harga' => $tiket->harga,
                'stok' => $tiket->stok
            ]);
        }
        return redirect()->route('admin.events.index')->with('success', 'Event berhasil diduplikat.');
    }

    /**
     * Challenge 1: Export to Excel (CSV)
     * Export daftar event beserta statistik tiket ke file CSV (dapat dibuka di Excel).
     */
    public function exportExcel()
    {
        $events = Event::with(['kategori', 'tikets'])->get();
        
        $fileName = 'events_export_' . date('Y-m-d') . '.csv';
        
        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );

        $columns = array('ID', 'Judul', 'Kategori', 'Lokasi', 'Tanggal & Waktu', 'Status', 'Total Tiket', 'Sisa Stok');

        $callback = function() use($events, $columns) {
            $file = fopen('php://output', 'w');
            
            // Add UTF-8 BOM for Excel to read Indonesian/special chars correctly
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            
            fputcsv($file, $columns);

            foreach ($events as $event) {
                $totalTiket = $event->tikets->count();
                $sisaStok = $event->tikets->sum('stok');

                fputcsv($file, array(
                    $event->id,
                    $event->judul,
                    $event->kategori->nama ?? '-',
                    $event->lokasi,
                    $event->tanggal_waktu->format('Y-m-d H:i:s'),
                    $event->status,
                    $totalTiket,
                    $sisaStok
                ));
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Challenge 2: Bulk Delete
     * Hapus banyak event sekaligus yang dipilih dari checklist table.
     */
    public function bulkDelete(Request $request)
    {
        $ids = $request->input('ids', []);
        if (empty($ids)) {
            return redirect()->back()->with('error', 'Pilih minimal satu event untuk dihapus.');
        }

        $events = Event::whereIn('id', $ids)->get();
        $deletedCount = 0;
        $skippedCount = 0;

        foreach ($events as $event) {
            if ($event->hasSales()) {
                $skippedCount++;
            } else {
                // Delete image
                if ($event->gambar && $event->gambar !== 'konser.jpg') {
                    Storage::disk('public')->delete($event->gambar);
                }
                $event->delete();
                $deletedCount++;
            }
        }

        $message = "Berhasil menghapus {$deletedCount} event.";
        if ($skippedCount > 0) {
            $message .= " {$skippedCount} event dilewati karena sudah memiliki penjualan.";
            return redirect()->route('admin.events.index')->with('warning', $message);
        }

        return redirect()->route('admin.events.index')->with('success', $message);
    }
}