<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu "Pengaturan Aplikasi" baru di grup Konfigurasi Persediaan (2026-08-16)
 * -- BEDA dari `admin.pengaturan.index` (itu Periode Stok Opname). Ini
 * murni Edit Alamat/No Telp OPD sendiri (Administrator > OPD sudah
 * dikunci read-only total, sumber datanya harus dari apisimak, tapi
 * apisimak belum tentu isi alamat/telepon lengkap -- OPD/UPT butuh cara
 * koreksi manual utk kebutuhan cetak laporan).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->insert([
            'modul_id' => 2,
            'induk_id' => DB::table('menu')->where('kode', 'psd.konfigurasi')->value('id'),
            'kode' => 'psd.konfigurasi.pengaturan',
            'nama' => 'Pengaturan Aplikasi',
            'nama_rute' => 'persediaan.pengaturan.index',
            'ikon' => 'cog-6-tooth',
            'no_urut' => 5,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.pengaturan.index')->delete();
    }
};
