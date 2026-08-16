<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ModulSeeder extends Seeder
{
    public function run(): void
    {
        // Modul lain (Anggaran, Pengadaan, Operasional, Laporan) ditambahkan lewat UI seiring Fase 2-5.
        // Master Data SENGAJA tidak jadi modul terpisah (keputusan user 2026-08-07: terlalu banyak
        // modul tidak optimal) -- semua data referensi (OPD, Unit Kerja, Pegawai, Kode Rekening,
        // Kode Anggaran, dst) tetap menu di bawah modul Administrator selamanya.
        DB::table('modul')->insertOrIgnore([
            [
                'kode'         => 'administrator',
                'nama'         => 'Administrator',
                'deskripsi'    => 'Modul pengelolaan pengguna, hak akses, modul, menu, pengaturan sistem, dan data referensi (Master Data)',
                'ikon'         => 'cog-6-tooth',
                'no_urut'      => 1,
                'status_aktif' => true,
                'created_at'   => now(),
                'updated_at'   => now(),
            ],
        ]);
    }
}
