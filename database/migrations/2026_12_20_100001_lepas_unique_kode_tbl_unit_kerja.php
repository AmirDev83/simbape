<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * apisimak mengirim banyak UPT (mis. SD di bawah satu kecamatan) dengan kode
 * yang sama, sehingga unique(kode) menolak ratusan baris saat sinkron OPD/UPT.
 * Kunci pencocokan sinkron adalah apisimak_id, bukan kode.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->index('kode');
        });
    }

    public function down(): void
    {
        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->dropIndex(['kode']);
            $table->unique('kode');
        });
    }
};
