<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Susulan langsung dari `2026_08_09_100003` (bug NULL di UNIQUE INDEX
 * MySQL) -- dikonfirmasi user perlu diperbaiki jg di 2 tabel Persediaan
 * yang SUDAH dipakai (`data_pejabat` 1 baris, `data_pengurus_pekerjaan` 4
 * baris saat migrasi ini ditulis, dicek dulu 0 duplikat sebelum dieksekusi
 * -- aman). Pola sama: kolom generated `unit_kerja_id_key =
 * COALESCE(unit_kerja_id, 0)`, unique index dipindah ke situ, data lama
 * TIDAK diubah/dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        $prefix = Schema::getConnection()->getTablePrefix();

        // ── data_pejabat ────────────────────────────────────────────
        // Index unique lama jg jadi satu2nya index pendukung FK opd_id --
        // wajib bikin index biasa dulu utk opd_id sblm drop, kalau tidak
        // MySQL nolak ("needed in a foreign key constraint", ditemukan
        // langsung lewat percobaan).
        Schema::table('data_pejabat', function (Blueprint $table) {
            $table->index('opd_id');
        });

        Schema::table('data_pejabat', function (Blueprint $table) use ($prefix) {
            $table->dropUnique("{$prefix}data_pejabat_opd_id_unit_kerja_id_unique");
        });

        DB::statement("ALTER TABLE `{$prefix}data_pejabat` ADD COLUMN `unit_kerja_id_key` BIGINT UNSIGNED GENERATED ALWAYS AS (COALESCE(`unit_kerja_id`, 0)) STORED AFTER `unit_kerja_id`");

        Schema::table('data_pejabat', function (Blueprint $table) {
            $table->unique(['opd_id', 'unit_kerja_id_key'], 'unik_data_pejabat');
        });

        // ── data_pengurus_pekerjaan ─────────────────────────────────
        Schema::table('data_pengurus_pekerjaan', function (Blueprint $table) {
            $table->index('opd_id');
        });

        Schema::table('data_pengurus_pekerjaan', function (Blueprint $table) use ($prefix) {
            $table->dropUnique("{$prefix}data_pengurus_pekerjaan_opd_id_unit_kerja_id_jabatan_unique");
        });

        DB::statement("ALTER TABLE `{$prefix}data_pengurus_pekerjaan` ADD COLUMN `unit_kerja_id_key` BIGINT UNSIGNED GENERATED ALWAYS AS (COALESCE(`unit_kerja_id`, 0)) STORED AFTER `unit_kerja_id`");

        Schema::table('data_pengurus_pekerjaan', function (Blueprint $table) {
            $table->unique(['opd_id', 'unit_kerja_id_key', 'jabatan'], 'unik_data_pengurus_pekerjaan');
        });
    }

    public function down(): void
    {
        Schema::table('data_pengurus_pekerjaan', function (Blueprint $table) {
            $table->dropUnique('unik_data_pengurus_pekerjaan');
            $table->dropColumn('unit_kerja_id_key');
            $table->unique(['opd_id', 'unit_kerja_id', 'jabatan']);
        });

        Schema::table('data_pejabat', function (Blueprint $table) {
            $table->dropUnique('unik_data_pejabat');
            $table->dropColumn('unit_kerja_id_key');
            $table->unique(['opd_id', 'unit_kerja_id']);
        });
    }
};
