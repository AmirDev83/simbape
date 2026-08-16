<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `unit_kerja_id` di skema bootstrap lama (2026-08-06) TIDAK nullable --
 * beda dari pola yang sudah benar di `pesanan_barang`/`rencana_anggaran`
 * (OPD tanpa UPT WAJIB bisa simpan `unit_kerja_id = null`). Ketauan lewat
 * uji nyata (`Livewire::test()`) 2026-08-15: gagal INSERT utk OPD tanpa
 * UPT dgn error constraint NOT NULL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penerimaan_barang', function (Blueprint $table) {
            $table->unsignedBigInteger('unit_kerja_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('penerimaan_barang', function (Blueprint $table) {
            $table->unsignedBigInteger('unit_kerja_id')->nullable(false)->change();
        });
    }
};
