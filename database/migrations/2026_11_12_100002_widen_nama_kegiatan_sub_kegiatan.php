<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Nama Kegiatan resmi SIPD ada yg 271 karakter (> varchar(255)) --
 * ditemukan saat import RKA_2026.xlsx. Diperlebar jadi 500, bukan dipotong.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['kegiatan_anggaran', 'sub_kegiatan_anggaran'] as $tabel) {
            DB::statement("ALTER TABLE `tbl_{$tabel}` MODIFY `nama` VARCHAR(500) NOT NULL");
        }
    }

    public function down(): void
    {
        foreach (['kegiatan_anggaran', 'sub_kegiatan_anggaran'] as $tabel) {
            DB::statement("ALTER TABLE `tbl_{$tabel}` MODIFY `nama` VARCHAR(255) NOT NULL");
        }
    }
};
