<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // VARCHAR(100) kekecilan utk nama OPD asli dari apisimak -- ditemukan
        // 2026-08-07 saat sync sungguhan gagal 1 baris: "Dinas Pemberdayaan
        // Perempuan dan Perlindungan Anak serta Pengendalian Penduduk dan
        // Keluarga Berencana" (~101 karakter). Disamakan ke 255 spt unit_kerja.nama.
        // Pakai raw SQL (bukan ->change()) krn doctrine/dbal belum terpasang.
        $prefix = Schema::getConnection()->getTablePrefix();

        DB::statement("ALTER TABLE `{$prefix}opd` MODIFY `nama` VARCHAR(255) NOT NULL");
    }

    public function down(): void
    {
        $prefix = Schema::getConnection()->getTablePrefix();

        DB::statement("ALTER TABLE `{$prefix}opd` MODIFY `nama` VARCHAR(100) NOT NULL");
    }
};
