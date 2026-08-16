<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 🔴 BUG NYATA ditemukan lewat tinker (2026-08-09): unique constraint
 * `unik_rka_sipd` dari migrasi sebelumnya TIDAK MENCEGAH duplikat kalau
 * `unit_kerja_id` NULL (kasus "OPD langsung", tanpa UPT) -- MySQL
 * memperlakukan tiap NULL di kolom UNIQUE INDEX sbg nilai BEDA satu sama
 * lain (NULL != NULL), jadi 2 baris identik dgn unit_kerja_id=NULL bisa
 * lolos disimpan berkali-kali. Ini persis skenario yg diminta user dijaga
 * (poin 3: "pastikan tidak terjadi duplicate disaat user entry
 * bersamaan").
 *
 * Fix: kolom generated `unit_kerja_id_key` = COALESCE(unit_kerja_id, 0) --
 * NULL diubah jadi 0 di kolom bantu ini, lalu UNIQUE INDEX dipindah ke
 * kolom bantu ini (bukan `unit_kerja_id` mentah). 2 baris sama2 "OPD
 * langsung" sekarang sama2 py `unit_kerja_id_key=0`, jadi ketangkep
 * duplikat oleh MySQL.
 *
 * Sekalian `sumber_dana_id` diubah wajib diisi (NOT NULL) -- field ini
 * wajib per baris RKA format SIPD (lihat CSV lampiran user), dan tabel
 * `rencana_anggaran` masih 0 baris data sungguhan jadi aman diubah.
 *
 * ⚠️ CATATAN UTK SESI BERIKUTNYA: pola sama (unique constraint dgn kolom
 * `unit_kerja_id` nullable, tanpa COALESCE) KEMUNGKINAN BESAR py bug sama
 * di `data_pejabat` (`unique(['opd_id','unit_kerja_id'])`) dan
 * `data_pengurus_pekerjaan` (`unique(['opd_id','unit_kerja_id','jabatan'])`)
 * -- BELUM diperbaiki di migrasi ini krn 2 tabel itu sudah dipakai
 * (bukan kosong lagi), perlu konfirmasi user dulu sebelum diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->dropUnique('unik_rka_sipd');
        });

        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->unsignedBigInteger('sumber_dana_id')->nullable(false)->change();
        });

        $prefix = Schema::getConnection()->getTablePrefix();
        DB::statement("ALTER TABLE `{$prefix}rencana_anggaran` ADD COLUMN `unit_kerja_id_key` BIGINT UNSIGNED GENERATED ALWAYS AS (COALESCE(`unit_kerja_id`, 0)) STORED AFTER `unit_kerja_id`");

        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->unique(
                ['tahun_anggaran', 'opd_id', 'unit_kerja_id_key', 'sub_kegiatan_id', 'kode_anggaran_id', 'sumber_dana_id'],
                'unik_rka_sipd'
            );
        });
    }

    public function down(): void
    {
        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->dropUnique('unik_rka_sipd');
            $table->dropColumn('unit_kerja_id_key');
            $table->unsignedBigInteger('sumber_dana_id')->nullable()->change();

            $table->unique(
                ['tahun_anggaran', 'opd_id', 'unit_kerja_id', 'sub_kegiatan_id', 'kode_anggaran_id', 'sumber_dana_id'],
                'unik_rka_sipd'
            );
        });
    }
};
