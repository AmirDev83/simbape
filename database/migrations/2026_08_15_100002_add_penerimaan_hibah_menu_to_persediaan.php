<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu "Penerimaan Hibah" (2026-08-15) -- standalone (sejajar Pengadaan),
 * BUKAN dinested dalam grup "Operasional" -- cuma 1 menu sejauh ini
 * (Penyaluran/Pengeluaran belum dibangun), grup baru premature kalau
 * isinya cuma 1 anak. Kalau nanti Penyaluran dibangun, baru pertimbangkan
 * kelompokkan jadi grup "Operasional".
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->insert([
            'modul_id' => 2,
            'induk_id' => null,
            'kode' => 'psd.penerimaan_hibah',
            'nama' => 'Penerimaan Hibah',
            'nama_rute' => 'persediaan.penerimaan-hibah.index',
            'ikon' => 'archive-box',
            'no_urut' => 8,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.penerimaan-hibah.index')->delete();
    }
};
