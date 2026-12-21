<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * No RKA hasil import = kode SKPD / kode sub kegiatan. Satu sub kegiatan punya
 * banyak baris (per rekening & sumber dana) yang berbagi nomor, jadi tidak unik.
 * RKA lama tidak diubah nomornya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->dropUnique(['no_rka']);
            $table->index('no_rka');
        });
    }

    public function down(): void
    {
        Schema::table('rencana_anggaran', function (Blueprint $table) {
            $table->dropIndex(['no_rka']);
            $table->unique('no_rka');
        });
    }
};
