<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Struktur Anggaran (Fungsi/Urusan/Program/Kegiatan) dijadikan per-OPD
 * (2026-08-09, susulan besar) -- sebelumnya cuma `sub_kegiatan_anggaran`
 * yg py `opd_id`, 4 level di atasnya GLOBAL (dipakai bareng semua OPD).
 * Ternyata gak sesuai data SIPD asli (`docs/DPAP BKD 2024.csv`): kode
 * Program/Kegiatan itu milik OPD masing2, bukan daftar bersama. User
 * eksplisit minta SEMUA 4 level (bukan cuma Program+Kegiatan) ikut
 * per-OPD, supaya konsisten & menghindari isolasi data yg bocor/tabrakan
 * pas OPD lain entry data sendiri-sendiri.
 *
 * Semua 5 tabel kosong (0 baris) kecuali `fungsi_anggaran` (1 baris data
 * uji sampah "123"/"adf" dari testing manual, dihapus di sini -- aman).
 * `opd_id` NOT NULL (bukan nullable spt tabel Persediaan yg py UPT-level,
 * krn Struktur Anggaran ATURAN KERAS-nya wewenang OPD murni, TIDAK ada
 * dimensi UPT -- konsisten dgn guard "UPT diblok total" yg sudah ada di
 * level Sub Kegiatan sebelumnya).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('fungsi_anggaran')->delete();

        Schema::table('fungsi_anggaran', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->foreignId('opd_id')->after('id')->constrained('opd');
            $table->unique(['opd_id', 'kode']);
        });

        // index() dulu sblm dropUnique() -- unique lama jd satu2nya index
        // pendukung FK (fungsi_id/urusan_id/program_id), MySQL nolak drop
        // tanpa index pengganti (ditemukan lewat percobaan langsung, pola
        // sama spt migrasi `2026_08_09_100004`).
        Schema::table('urusan_anggaran', function (Blueprint $table) {
            $table->index('fungsi_id');
        });
        Schema::table('urusan_anggaran', function (Blueprint $table) {
            $table->dropUnique(['fungsi_id', 'kode']);
            $table->foreignId('opd_id')->after('id')->constrained('opd');
            $table->unique(['opd_id', 'fungsi_id', 'kode']);
        });

        Schema::table('program_anggaran', function (Blueprint $table) {
            $table->index('urusan_id');
        });
        Schema::table('program_anggaran', function (Blueprint $table) {
            $table->dropUnique(['urusan_id', 'kode']);
            $table->foreignId('opd_id')->after('id')->constrained('opd');
            $table->unique(['opd_id', 'urusan_id', 'kode']);
        });

        Schema::table('kegiatan_anggaran', function (Blueprint $table) {
            $table->index('program_id');
        });
        Schema::table('kegiatan_anggaran', function (Blueprint $table) {
            $table->dropUnique(['program_id', 'kode']);
            $table->foreignId('opd_id')->after('id')->constrained('opd');
            $table->unique(['opd_id', 'program_id', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::table('kegiatan_anggaran', function (Blueprint $table) {
            $table->dropUnique(['opd_id', 'program_id', 'kode']);
            $table->dropConstrainedForeignId('opd_id');
            $table->unique(['program_id', 'kode']);
        });

        Schema::table('program_anggaran', function (Blueprint $table) {
            $table->dropUnique(['opd_id', 'urusan_id', 'kode']);
            $table->dropConstrainedForeignId('opd_id');
            $table->unique(['urusan_id', 'kode']);
        });

        Schema::table('urusan_anggaran', function (Blueprint $table) {
            $table->dropUnique(['opd_id', 'fungsi_id', 'kode']);
            $table->dropConstrainedForeignId('opd_id');
            $table->unique(['fungsi_id', 'kode']);
        });

        Schema::table('fungsi_anggaran', function (Blueprint $table) {
            $table->dropUnique(['opd_id', 'kode']);
            $table->dropConstrainedForeignId('opd_id');
            $table->unique(['kode']);
        });
    }
};
