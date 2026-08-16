<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu "Buku Penerimaan" (2026-08-15) -- format identik
 * `docs/BUKU PENERIMAAN  .xlsx`. Sumber: UNION item Pengadaan (status
 * `selesai`) + Penerimaan Hibah (status `terverifikasi`). Lihat memory
 * session "laporan-persediaan-design" utk pemetaan kolom lengkap.
 */
return new class extends Migration
{
    public function up(): void
    {
        $laporanId = DB::table('menu')->where('kode', 'psd.laporan')->value('id');

        DB::table('menu')->insert([
            'modul_id' => 2,
            'induk_id' => $laporanId,
            'kode' => 'psd.laporan.buku_penerimaan',
            'nama' => 'Buku Penerimaan',
            'nama_rute' => 'persediaan.buku-penerimaan.index',
            'ikon' => 'document-duplicate',
            'no_urut' => 4,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.buku-penerimaan.index')->delete();
    }
};
