<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Nomor Surat Tugas Penyerahan (diisi bersama tahap BAP Hasil). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan_barang', fn (Blueprint $table) => $table->string('no_surat_tugas_penyerahan', 150)->nullable()->after('no_surat_tugas'));
    }

    public function down(): void
    {
        Schema::table('pesanan_barang', fn (Blueprint $table) => $table->dropColumn('no_surat_tugas_penyerahan'));
    }
};
