<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `pengumuman.gambar` sudah ada dari awal (utk thumbnail/ilustrasi). Kolom
 * `berkas` ditambah utk lampiran dokumen (PDF/Office, pola sama spt
 * `regulasi.path_berkas`) -- keputusan user 2026-08-07: "Pengumuman
 * sediakan juga gambar dan file".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengumuman', function (Blueprint $table) {
            $table->string('berkas', 255)->nullable()->after('gambar');
            $table->integer('ukuran_berkas')->nullable()->after('berkas');
        });
    }

    public function down(): void
    {
        Schema::table('pengumuman', function (Blueprint $table) {
            $table->dropColumn(['berkas', 'ukuran_berkas']);
        });
    }
};
