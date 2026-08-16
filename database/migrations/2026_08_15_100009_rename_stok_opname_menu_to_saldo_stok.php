<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rename menu "Stok Opname" -> "Saldo Stok" (2026-08-15) -- istilah "Stok
 * Opname" direservasi utk laporan resmi BMD (Berita Acara hitung fisik,
 * Fase 3, belum dibangun). Yang sudah dibangun 2026-08-15 itu snapshot
 * saldo real-time, bukan proses BA -- lihat memory session
 * "laporan-persediaan-design" utk analisis lengkap. Route/namespace
 * (`persediaan.stok-opname.index`, `Persediaan\StokOpname\Index`) SENGAJA
 * TIDAK diubah (cuma label tampilan) supaya grant `level_menu` yang sudah
 * ada tidak putus.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.stok-opname.index')->update([
            'nama' => 'Saldo Stok',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.stok-opname.index')->update([
            'nama' => 'Stok Opname',
            'updated_at' => now(),
        ]);
    }
};
