<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lampiran bukti RKA (dokumen RKPA asli dari SIPD) -- keputusan user
 * 2026-08-08: SIMBAPE cuma penerima pagu final (spt sistem lama), BUKAN
 * alat susun RKPA (indikator kinerja/rincian item TIDAK direplikasi,
 * biar tidak jadi salinan kedua yg bisa basi dari SIPD). Dokumen sumber
 * dilampirkan di sini sbg bukti/audit trail, disimpan di disk
 * `dokumen_internal` (config/filesystems.php, DI LUAR `storage/app/public`
 * -- tidak boleh diakses langsung via URL), diunduh lewat
 * RencanaAnggaranDokumenController yg cek auth+applyScope dulu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->string('path_dokumen', 255)->nullable()->after('rincian_bulanan');
            $table->char('hash_dokumen', 64)->nullable()->after('path_dokumen');
        });
    }

    public function down(): void
    {
        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->dropColumn(['path_dokumen', 'hash_dokumen']);
        });
    }
};
