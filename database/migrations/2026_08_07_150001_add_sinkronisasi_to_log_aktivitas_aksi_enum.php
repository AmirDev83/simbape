<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tambah 'sinkronisasi' ke enum aksi -- dipakai UserActivityLogger saat
        // proses Sinkron Sekarang apisimak (Administrator\IntegrasiApisimak).
        // Ketahuan hilang 2026-08-07: enum lama cuma
        // masuk/keluar/tambah/ubah/hapus/lihat/ekspor/verifikasi/unggah/unduh,
        // insert dgan aksi='sinkronisasi' gagal (data truncated for column 'aksi').
        $prefix = Schema::getConnection()->getTablePrefix();

        DB::statement("ALTER TABLE `{$prefix}log_aktivitas` MODIFY `aksi` ENUM('masuk','keluar','tambah','ubah','hapus','lihat','ekspor','verifikasi','unggah','unduh','sinkronisasi') NOT NULL");
    }

    public function down(): void
    {
        $prefix = Schema::getConnection()->getTablePrefix();

        DB::statement("ALTER TABLE `{$prefix}log_aktivitas` MODIFY `aksi` ENUM('masuk','keluar','tambah','ubah','hapus','lihat','ekspor','verifikasi','unggah','unduh') NOT NULL");
    }
};
