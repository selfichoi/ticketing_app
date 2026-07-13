<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventStatusHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'status_sebelumnya',
        'status_baru',
        'tanggal_waktu_sebelumnya',
        'tanggal_waktu_baru',
        'user_id',
    ];

    protected $casts = [
        'tanggal_waktu_sebelumnya' => 'datetime',
        'tanggal_waktu_baru' => 'datetime',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
