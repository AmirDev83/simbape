<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kode SIPD (mis. "1.01.0.00.0.00.01.0000") -- BEDA dari `kode` apisimak
 * ("24", "290101"). Diisi OTOMATIS oleh import RKA saat nama OPD/UPT di file
 * RKA berhasil dicocokkan ke OPD/UPT hasil sinkron apisimak; import
 * berikutnya cocok lewat kolom ini (bukan nama lagi).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['opd', 'unit_kerja'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->string('kode_sipd', 40)->nullable()->after('kode')->index();
            });
        }
    }

    public function down(): void
    {
        foreach (['opd', 'unit_kerja'] as $tabel) {
            Schema::table($tabel, function (Blueprint $table) {
                $table->dropColumn('kode_sipd');
            });
        }
    }
};
