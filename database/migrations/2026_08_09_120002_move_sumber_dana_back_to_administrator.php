<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Koreksi langsung susulan `2026_08_09_120001` (hari sama): user minta
 * Sumber Dana DIKEMBALIKAN ke Administrator -- Kode Anggaran/Struktur
 * Anggaran/Jenis Barang/Barang TETAP di Persediaan, cuma Sumber Dana yg
 * dibatalkan pindahnya.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->where('kode', 'psd.sumber_dana')->update([
            'modul_id' => 1, 'induk_id' => DB::table('menu')->where('kode', 'adm.master')->value('id'), 'kode' => 'adm.master.sumber_dana',
            'nama_rute' => 'admin.sumber-dana.index', 'no_urut' => 7, 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('id', 32)->update([
            'modul_id' => 2, 'induk_id' => null, 'kode' => 'psd.sumber_dana',
            'nama_rute' => 'persediaan.sumber-dana.index', 'no_urut' => 6, 'updated_at' => now(),
        ]);
    }
};
