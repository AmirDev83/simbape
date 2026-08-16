<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu "Pengadaan" baru di Persediaan (2026-08-14) -- 1 menu tunggal utk
 * seluruh rantai 7 tahap (Order Barang, Surat Rekanan, Surat Pembelian,
 * Surat Tugas, BAP Hasil Pekerjaan, BAP Serah Terima Barang, BAP
 * Penyerahan Barang), BUKAN 7 menu terpisah -- dikonfirmasi dari
 * referensi UI user (grid "Data Surat Pesanan" + panel rekap + tombol
 * "Proses Selanjutnya" kontekstual), lihat memory session utk detail.
 * Standalone (sejajar Data Rekanan/Rekening/RKA), no_urut 7 (setelah
 * RKA=6).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->insert([
            'modul_id' => 2,
            'induk_id' => null,
            'kode' => 'psd.pengadaan',
            'nama' => 'Pengadaan',
            'nama_rute' => 'persediaan.pengadaan.index',
            'ikon' => 'truck',
            'no_urut' => 7,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.pengadaan.index')->delete();
    }
};
