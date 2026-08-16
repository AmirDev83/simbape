<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah `unit_kerja_id` (nullable) ke 3 tabel Master Pejabat OPD --
 * sebelumnya cuma `opd_id`, jadi TIDAK BISA bedakan pejabat/panitia/
 * penerima barang milik OPD-langsung vs milik 1 UPT tertentu (melanggar
 * ATURAN KERAS §1: setiap tabel OPD/UPT-scoped WAJIB `opd_id` DAN
 * `unit_kerja_id`). Ditemukan user 2026-08-08 saat nyoba halaman read-only
 * (Administrator\PejabatOpd\Index) -- picker OPD-nya tidak punya dimensi
 * UPT sama sekali. `null` = data milik OPD langsung (konsisten pola
 * `pegawai.unit_kerja_id`/`rencana_anggaran` dst), terisi = milik UPT itu.
 * Ketiga tabel masih 0 baris -- aman tanpa migrasi data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pejabat_opd', function (Blueprint $table) {
            $table->foreignId('unit_kerja_id')->nullable()->after('opd_id')->constrained('unit_kerja');
        });

        Schema::table('panitia_pph', function (Blueprint $table) {
            $table->foreignId('unit_kerja_id')->nullable()->after('opd_id')->constrained('unit_kerja');
        });

        Schema::table('penerima_barang_opd', function (Blueprint $table) {
            $table->foreignId('unit_kerja_id')->nullable()->after('opd_id')->constrained('unit_kerja');
        });
    }

    public function down(): void
    {
        Schema::table('penerima_barang_opd', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_kerja_id');
        });

        Schema::table('panitia_pph', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_kerja_id');
        });

        Schema::table('pejabat_opd', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_kerja_id');
        });
    }
};
