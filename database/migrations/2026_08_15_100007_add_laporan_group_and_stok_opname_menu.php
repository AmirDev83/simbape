<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Grup menu "Laporan" (2026-08-15) -- sesuai rencana lama 4-submodule
 * RKA/Pengadaan/Operasional/Laporan yg dari awal direncanakan masuk
 * Persediaan (lihat memory session "operasional-penyaluran-design"). Dibuat
 * sbg GRUP langsung (bukan standalone dulu spt Penerimaan Hibah/Pengadaan
 * dulunya) krn sudah direncanakan bakal py beberapa anak sekaligus
 * (Stok Opname, Kartu Barang, Laporan RKA/Pengadaan/Penerimaan Hibah,
 * nanti BAP Stok Opname) -- bukan spekulatif kayak kasus grup 1-anak yg
 * dulu sengaja dihindari.
 *
 * "Stok Opname" (laporan pertama) -- baca `StokOpname::stokTerkini()` per
 * OPD/UPT, murni read-only (bukan proses hitung fisik/BAP -- itu ditunda,
 * beda fase, lihat memory session).
 */
return new class extends Migration
{
    public function up(): void
    {
        $laporanId = DB::table('menu')->insertGetId([
            'modul_id' => 2,
            'induk_id' => null,
            'kode' => 'psd.laporan',
            'nama' => 'Laporan',
            'nama_rute' => null,
            'ikon' => 'chart-bar-square',
            'no_urut' => 10,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('menu')->insert([
            'modul_id' => 2,
            'induk_id' => $laporanId,
            'kode' => 'psd.laporan.stok_opname',
            'nama' => 'Stok Opname',
            'nama_rute' => 'persediaan.stok-opname.index',
            'ikon' => 'archive-box',
            'no_urut' => 1,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.stok-opname.index')->delete();
        DB::table('menu')->where('kode', 'psd.laporan')->delete();
    }
};
