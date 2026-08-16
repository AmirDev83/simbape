<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Urusan (`fungsi_anggaran`) & Bidang Urusan (`urusan_anggaran`) DIBALIK
 * lagi dari per-OPD (migrasi `2026_08_09_110001`) jadi GLOBAL (2026-08-09,
 * susulan sama hari). Ketahuan dari data uji nyata: 2 kolom ini itu
 * klasifikasi NASIONAL baku (Permendagri 90/2019), bukan milik OPD --
 * kalau tetap per-OPD, tiap OPD (40-50+) harus ngetik ULANG kode+nama yg
 * SAMA PERSIS, rawan typo/inkonsisten antar OPD (mis. "URUSAN PEMERINTAH"
 * vs "Urusan Pemerintahan" utk kode yg semestinya identik) -- ngerusak
 * laporan rekap lintas-OPD.
 *
 * Program/Kegiatan/Sub Kegiatan TETAP per-OPD (tidak disentuh) -- itu
 * rencana kerja milik masing2 OPD sungguhan, boleh beda antar OPD.
 *
 * Kedua tabel cuma py 1 baris data uji (opd_id=9) -- aman didrop kolomnya,
 * datanya dipertahankan (cuma kolom opd_id yg hilang).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Index `fungsi_id` sudah ada dari migrasi 110001. Unique
        // (opd_id,fungsi_id,kode)/(opd_id,kode) itu jg satu2nya index
        // pendukung FK `opd_id` -- tambah index polos di `opd_id` DULU
        // sblm dropUnique(), baru dropConstrainedForeignId() (pola sama
        // spt migrasi 110001, MySQL nolak drop tanpa index pengganti).
        Schema::table('urusan_anggaran', function (Blueprint $table) {
            $table->index('opd_id');
        });
        Schema::table('urusan_anggaran', function (Blueprint $table) {
            $table->dropUnique(['opd_id', 'fungsi_id', 'kode']);
            $table->dropConstrainedForeignId('opd_id');
            $table->unique(['fungsi_id', 'kode']);
        });

        Schema::table('fungsi_anggaran', function (Blueprint $table) {
            $table->index('opd_id');
        });
        Schema::table('fungsi_anggaran', function (Blueprint $table) {
            $table->dropUnique(['opd_id', 'kode']);
            $table->dropConstrainedForeignId('opd_id');
            $table->unique(['kode']);
        });
    }

    public function down(): void
    {
        DB::table('fungsi_anggaran')->delete();
        DB::table('urusan_anggaran')->delete();

        Schema::table('fungsi_anggaran', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->foreignId('opd_id')->after('id')->constrained('opd');
            $table->unique(['opd_id', 'kode']);
        });

        Schema::table('urusan_anggaran', function (Blueprint $table) {
            $table->dropUnique(['fungsi_id', 'kode']);
            $table->foreignId('opd_id')->after('id')->constrained('opd');
            $table->unique(['opd_id', 'fungsi_id', 'kode']);
        });
    }
};
