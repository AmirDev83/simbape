<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu "Buku Pengeluaran" (2026-08-15) -- format identik
 * `docs/BUKU PENGELUARAN .xlsx`. Sumber: `item_pemakaian_barang` (status
 * `terverifikasi`), "Untuk" = `ruangan.nama`. 0 gap skema. Lihat memory
 * session "laporan-persediaan-design".
 */
return new class extends Migration
{
    public function up(): void
    {
        $laporanId = DB::table('menu')->where('kode', 'psd.laporan')->value('id');

        DB::table('menu')->insert([
            'modul_id' => 2,
            'induk_id' => $laporanId,
            'kode' => 'psd.laporan.buku_pengeluaran',
            'nama' => 'Buku Pengeluaran',
            'nama_rute' => 'persediaan.buku-pengeluaran.index',
            'ikon' => 'document-text',
            'no_urut' => 3,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.buku-pengeluaran.index')->delete();
    }
};
