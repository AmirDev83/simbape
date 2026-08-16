<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Susulan Data Ruangan (2026-08-15, sesi sama hari) -- 2 koreksi user:
 * 1. `kode` sekarang WAJIB & UNIK, di-generate OTOMATIS server-side
 *    (format `{kode opd}.{kode UPT atau 'OPD'}.{4 digit urut}`, lihat
 *    `generateKodeRuangan()` di Livewire component) -- sebelumnya manual
 *    isian bebas, berisiko duplikat/typo.
 * 2. `nama` dipangkas dari 150 jadi 100 karakter (konvensi field nama
 *    ruangan yang wajar, dikonfirmasi user).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ruangan', function (Blueprint $table) {
            $table->string('nama', 100)->change();
            $table->string('kode', 50)->nullable(false)->change();
        });

        Schema::table('ruangan', function (Blueprint $table) {
            $table->unique('kode');
        });
    }

    public function down(): void
    {
        Schema::table('ruangan', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->string('kode', 50)->nullable()->change();
            $table->string('nama', 150)->change();
        });
    }
};
