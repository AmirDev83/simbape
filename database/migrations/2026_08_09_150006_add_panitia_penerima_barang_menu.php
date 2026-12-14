<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu "Panitia Penerima Barang" baru di grup Konfigurasi Persediaan
 * (2026-08-09) -- pakai ulang skema `panitia_pph`/`panitia_pph_anggota`
 * (dikonfirmasi user = konsep yg sama dgn PPHP), lihat FSD §9 v3.35.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->insert([
            'modul_id' => 2,
            'induk_id' => DB::table('menu')->where('kode', 'psd.konfigurasi')->value('id'),
            'kode' => 'psd.konfigurasi.panitia_penerima_barang',
            'nama' => 'Panitia Penerima Barang',
            'nama_rute' => 'persediaan.panitia-penerima-barang.index',
            'ikon' => 'user-group',
            'no_urut' => 3,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.panitia-penerima-barang.index')->delete();
    }
};
