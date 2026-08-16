<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Koreksi penamaan jabatan (2026-08-08, susulan): jabatan yg sebelumnya
 * dikode `pptk` (Pejabat Pelaksana Teknis Kegiatan) SEHARUSNYA `ppk`
 * (Pejabat Pembuat Komitmen) -- dikonfirmasi user, salah label sejak awal,
 * BUKAN 2 peran berbeda. Rename enum value + label, data existing (kalau
 * ada) ikut dimigrasikan.
 */
return new class extends Migration
{
    public function up(): void
    {
        $prefix = Schema::getConnection()->getTablePrefix();

        DB::statement("ALTER TABLE `{$prefix}data_pengurus_pekerjaan` MODIFY `jabatan` ENUM('pengguna_anggaran','kuasa_pengguna_anggaran','pejabat_penatausahaan_barang','pengurus_barang','pptk','ppk')");

        DB::table('data_pengurus_pekerjaan')->where('jabatan', 'pptk')->update(['jabatan' => 'ppk']);

        DB::statement("ALTER TABLE `{$prefix}data_pengurus_pekerjaan` MODIFY `jabatan` ENUM('pengguna_anggaran','kuasa_pengguna_anggaran','pejabat_penatausahaan_barang','pengurus_barang','ppk')");
    }

    public function down(): void
    {
        $prefix = Schema::getConnection()->getTablePrefix();

        DB::statement("ALTER TABLE `{$prefix}data_pengurus_pekerjaan` MODIFY `jabatan` ENUM('pengguna_anggaran','kuasa_pengguna_anggaran','pejabat_penatausahaan_barang','pengurus_barang','ppk','pptk')");

        DB::table('data_pengurus_pekerjaan')->where('jabatan', 'ppk')->update(['jabatan' => 'pptk']);

        DB::statement("ALTER TABLE `{$prefix}data_pengurus_pekerjaan` MODIFY `jabatan` ENUM('pengguna_anggaran','kuasa_pengguna_anggaran','pejabat_penatausahaan_barang','pengurus_barang','pptk')");
    }
};
