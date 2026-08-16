<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bug nyata ditemukan saat evaluasi (2026-08-15/16): `tgl_opname` (tanggal
 * FISIK hitung dilakukan) sempat dipakai jg utk scoping "tahun mana yang
 * di-opname" via `whereYear('tgl_opname', ...)` -- SALAH, karena hitung
 * fisik bisa terjadi kapan saja (mis. Januari 2026 memeriksa saldo TAHUN
 * 2025), tanggal fisik tidak selalu satu tahun dgn tahun yang diperiksa.
 * Tambah kolom `tahun` EKSPLISIT (independen dari `tgl_opname`), scoping
 * "1 sesi per OPD/UPT per tahun" WAJIB pakai kolom ini, BUKAN
 * `whereYear('tgl_opname', ...)` lagi.
 */
return new class extends Migration
{
    public function up(): void
    {
        $prefix = Schema::getConnection()->getTablePrefix();

        Schema::table('stok_opname_fisik', function (Blueprint $table) {
            $table->char('tahun', 4)->nullable()->after('tgl_opname');
        });

        DB::statement("UPDATE `{$prefix}stok_opname_fisik` SET tahun = YEAR(tgl_opname) WHERE tahun IS NULL");

        Schema::table('stok_opname_fisik', function (Blueprint $table) {
            $table->char('tahun', 4)->nullable(false)->change();
        });

        // `unit_kerja_id` NULL utk OPD tanpa UPT -- MySQL memperlakukan tiap
        // NULL sbg BEDA di unique index (gotcha yg sama persis sudah
        // ditemukan & diperbaiki di `data_pejabat`/`data_pengurus_pekerjaan`,
        // lihat migrasi `2026_08_09_100004`), jadi WAJIB pola kolom
        // generated `COALESCE(unit_kerja_id, 0)`, BUKAN unique langsung ke
        // kolom nullable-nya.
        DB::statement("ALTER TABLE `{$prefix}stok_opname_fisik` ADD COLUMN `unit_kerja_id_key` BIGINT UNSIGNED GENERATED ALWAYS AS (COALESCE(`unit_kerja_id`, 0)) STORED AFTER `unit_kerja_id`");

        Schema::table('stok_opname_fisik', function (Blueprint $table) {
            $table->unique(['opd_id', 'unit_kerja_id_key', 'tahun'], 'unik_stok_opname_fisik');
        });
    }

    public function down(): void
    {
        Schema::table('stok_opname_fisik', function (Blueprint $table) {
            $table->dropUnique('unik_stok_opname_fisik');
            $table->dropColumn('unit_kerja_id_key');
            $table->dropColumn('tahun');
        });
    }
};
