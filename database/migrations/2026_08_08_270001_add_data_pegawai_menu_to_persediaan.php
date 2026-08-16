<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu "Data Pegawai" baru di Persediaan (2026-08-08, susulan) -- diminta
 * user krn Operator OPD/UPT gak punya akses modul Administrator sama
 * sekali, jadi gak bisa nambah Pegawai kalau Super Admin belum sempat
 * input. Halamannya SAMA PERSIS dgn `Administrator\Pegawai\Index` (lihat
 * `Persediaan\DataPegawai\Index`), cuma menu-nya standalone (sejajar Data
 * Rekanan, bukan di dalam grup Konfigurasi -- dikonfirmasi user).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->insert([
            'modul_id' => 2,
            'induk_id' => null,
            'kode' => 'psd.data_pegawai',
            'nama' => 'Data Pegawai',
            'nama_rute' => 'persediaan.data-pegawai.index',
            'ikon' => 'users',
            'no_urut' => 3,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.data-pegawai.index')->delete();
    }
};
