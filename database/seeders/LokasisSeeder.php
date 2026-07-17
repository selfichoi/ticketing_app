<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LokasisSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Mengisi data awal tabel lokasis sesuai ketentuan soal.
     */
    public function run(): void
    {
        DB::table('lokasis')->insert([
            ['id' => 1, 'nama_lokasi' => 'Stadion Utama',    'aktif' => 'Y', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'nama_lokasi' => 'Galeri Seni Kota', 'aktif' => 'Y', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'nama_lokasi' => 'Taman Kota',       'aktif' => 'Y', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}


