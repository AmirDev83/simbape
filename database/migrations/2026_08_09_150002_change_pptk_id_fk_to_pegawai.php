<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `rencana_anggaran.pptk_id` diubah FK dari `pengguna` (akun sistem) ke
 * `pegawai` (orangnya) -- keputusan lama (FSD §9 v3.10) yg belum sempat
 * dieksekusi krn RKA masih PAUSE, dieksekusi sekarang. Nilainya ke depan
 * ditarik dari `data_pengurus_pekerjaan` dgn `jabatan='ppk'` (BUKAN 'pptk'
 * -- jabatan itu sudah di-drop/diganti nama jadi PPK di v3.14, dikonfirmasi
 * user 2026-08-09 keduanya peran YANG SAMA, cuma nama kolom `pptk_id` di
 * tabel ini SENGAJA TIDAK ikut di-rename, biar gak perlu migrasi rename
 * kolom yg berisiko cuma demi konsistensi penamaan).
 *
 * `rencana_anggaran` masih 0 baris (belum ada UI entry) -- aman diubah
 * FK-nya langsung, gak perlu migrasi data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pptk_id');
        });

        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->foreignId('pptk_id')->nullable()->after('sumber_dana_id')->constrained('pegawai');
        });
    }

    public function down(): void
    {
        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pptk_id');
        });

        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->foreignId('pptk_id')->nullable()->constrained('pengguna');
        });
    }
};
