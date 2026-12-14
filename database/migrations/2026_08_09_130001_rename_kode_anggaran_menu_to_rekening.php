<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Samakan istilah dgn SIPD asli (2026-08-09, dikonfirmasi user, cek
 * langsung ke `docs/DPAP BKD 2024.csv`): kolom SIPD namanya "KODE
 * REKENING"/"NAMA REKENING", BUKAN "Kode Anggaran" (istilah itu kita
 * karang sendiri di awal proyek) -- operator yg terbiasa layar SIPD asli
 * bisa bingung. Ganti label menu SAJA (nama kelas/tabel/kolom TETAP
 * `KodeAnggaran`/`kode_anggaran`, jangan diubah -- resiko migrasi rename
 * tabel gak sepadan cuma demi label).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->where('kode', 'psd.kode_anggaran')->update(['nama' => 'Rekening', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('menu')->where('id', 20)->update(['nama' => 'Kode Anggaran', 'updated_at' => now()]);
    }
};
