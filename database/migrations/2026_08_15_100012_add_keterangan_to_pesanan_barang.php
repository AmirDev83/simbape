<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gap ditemukan saat analisis "Buku Penerimaan" (2026-08-15, lihat memory
 * session "laporan-persediaan-design") -- kolom "Ket" di
 * `docs/BUKU PENERIMAAN  .xlsx` gak ada rumahnya di `pesanan_barang` sama
 * sekali (beda dari `penerimaan_barang` yg sudah py `keterangan`). Field
 * ini SENGAJA belum ada UI utk mengisinya di form Pengadaan manapun --
 * itu backlog terpisah kalau operator butuh isi manual, laporan ini
 * cukup tampilkan kosong utk baris dari Pengadaan sampai backlog itu
 * dikerjakan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan_barang', function (Blueprint $table) {
            $table->text('keterangan')->nullable()->after('no_bku');
        });
    }

    public function down(): void
    {
        Schema::table('pesanan_barang', function (Blueprint $table) {
            $table->dropColumn('keterangan');
        });
    }
};
