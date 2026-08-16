<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu "Laporan Persediaan" (2026-08-15) -- laporan mutasi tahunan per
 * barang (Saldo Awal Jan -> Masuk setahun -> Keluar setahun -> Saldo Akhir),
 * format identik `docs/LAPORAN PERSEDIAAN .xlsx`. Murni query agregat dari
 * `stok_opname`, TIDAK ADA tabel/kolom baru. Lihat memory session
 * "laporan-persediaan-design" utk pemetaan kolom lengkap.
 */
return new class extends Migration
{
    public function up(): void
    {
        $laporanId = DB::table('menu')->where('kode', 'psd.laporan')->value('id');

        DB::table('menu')->insert([
            'modul_id' => 2,
            'induk_id' => $laporanId,
            'kode' => 'psd.laporan.mutasi_persediaan',
            'nama' => 'Laporan Persediaan',
            'nama_rute' => 'persediaan.laporan-persediaan.index',
            'ikon' => 'chart-bar',
            'no_urut' => 2,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.laporan-persediaan.index')->delete();
    }
};
