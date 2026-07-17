<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lokasi extends Model
{
    protected $fillable = [
        'nama_lokasi',
        'aktif',
    ];

    /**
     * Scope untuk mengambil hanya lokasi yang aktif (aktif = 'Y').
     * Digunakan untuk dropdown di form event. 
     */
    public function scopeAktif($query)
    {
        return $query->where('aktif', 'Y');
    }

    /**
     * Relasi ke Event.
     */
    public function events()
    {
        return $this->hasMany(Event::class);
    }
}


