<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu "Beranda" (2026-08-15) -- dashboard KHUSUS modul Persediaan (ringkasan
 * RKA/Pengadaan/Penerimaan Hibah/Pemakaian/Stok), BEDA dari halaman
 * `/dashboard` generik (`resources/views/dashboard.blade.php`, placeholder
 * kosong dipakai semua modul). Ditambahkan sbg menu paling atas (no_urut 0,
 * induk_id null, standalone sejajar Konfigurasi) -- pola sama `admin.home`
 * di modul Administrator, cuma isinya beneran (bukan placeholder).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->insert([
            'modul_id' => 2,
            'induk_id' => null,
            'kode' => 'psd.home',
            'nama' => 'Beranda',
            'nama_rute' => 'persediaan.home.index',
            'ikon' => 'home',
            'no_urut' => 0,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.home.index')->delete();
    }
};
