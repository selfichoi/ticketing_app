<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    use HasFactory;

    /**
     * 2.1.1: Define Fillable Fields
     * Field yang diizinkan untuk mass assignment, disesuaikan dengan migration
     */
    protected $fillable = [
        'user_id',
        'kategori_id',
        'lokasi_id',
        'judul',
        'deskripsi',
        'lokasi',
        'gambar',
        'tanggal_waktu',
    ];

    /**
     * Cast field tanggal_waktu menjadi instance Carbon (Datetime)
     */
    protected $casts = [
        'tanggal_waktu' => 'datetime',
    ];

    // ==========================================
    // 2.1.2: Define Relationships
    // ==========================================

    /**
     * Relasi ke model Tiket (Satu Event memiliki banyak Tiket)
     */
    public function tikets()
    {
        return $this->hasMany(Tiket::class);
    }

    /**
     * Relasi ke model Kategori (Event dimiliki oleh satu Kategori)
     */
    public function kategori()
    {
        return $this->belongsTo(Kategori::class);
    }

    /**
     * Relasi ke model User (Event dibuat/dimiliki oleh satu User/Penyelenggara)
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi ke model Order (Satu Event memiliki banyak Order/Penjualan)
     */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Relasi ke model Lokasi (Event dimiliki oleh satu Lokasi dari tabel lokasis)
     */
    public function lokasiRef()
    {
        return $this->belongsTo(Lokasi::class, 'lokasi_id');
    }

    // ==========================================
    // 2.1.3: Add Status Attribute (Accessor)
    // ==========================================

    /**
     * Accessor untuk mendapatkan status event
     * Dipanggil dengan: $event->status
     */
    public function getStatusAttribute()
    {
        $now = Carbon::now();
        $tanggalWaktu = $this->tanggal_waktu;

        if ($tanggalWaktu > $now) {
            return 'Upcoming';
        }

        // Ongoing: Jika waktu mulai sudah lewat dan masih dalam rentang 3 jam sejak dimulai
        if ($tanggalWaktu <= $now && $tanggalWaktu >= $now->copy()->subHours(3)) {
            return 'Ongoing';
        }

        return 'Completed';
    }

    // ==========================================
    // 2.1.4: Add Helper Methods
    // ==========================================

    /**
     * Cek apakah event ini sudah memiliki penjualan tiket (order)
     */
    public function hasSales()
    {
        return $this->orders()->exists();
    }

    // ==========================================
    // 2.1.5: Add Query Scopes
    // ==========================================

    /**
     * Scope untuk memfilter event yang akan datang
     */
    public function scopeUpcoming($query)
    {
        return $query->where('tanggal_waktu', '>', Carbon::now());
    }

    /**
     * Scope untuk memfilter event yang sedang berlangsung (dalam 3 jam terakhir)
     */
    public function scopeOngoing($query)
    {
        $now = Carbon::now();
        return $query->where('tanggal_waktu', '<=', $now)
                     ->where('tanggal_waktu', '>=', $now->copy()->subHours(3));
    }

    /**
     * Scope untuk memfilter event yang sudah selesai (lebih dari 3 jam yang lalu)
     */
    public function scopeCompleted($query)
    {
        return $query->where('tanggal_waktu', '<', Carbon::now()->subHours(3));
    }

    /**
     * Relasi ke model EventStatusHistory (Satu Event memiliki banyak riwayat perubahan status/tanggal)
     */
    public function statusHistories()
    {
        return $this->hasMany(EventStatusHistory::class);
    }

    // ==========================================
    // 2.1.6: Add Image URL Accessor
    // ==========================================

    /**
     * Accessor untuk mendapatkan URL Gambar event
     * Dipanggil dengan: $event->image_url
     */
    public function getImageUrlAttribute()
    {
        $url = $this->gambar;

        // 1. Jika path gambar berupa URL utuh yang valid (misal: http://...)
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }

        // 2. Jika file gambar ada di storage local
        if ($url && Storage::disk('public')->exists($url)) {
            return Storage::url($url);
        }

        // 3. Fallback jika tidak ada gambar
        return asset('images/konser.jpg'); // Pastikan file konser.jpg ada di folder public/images/
    }
}