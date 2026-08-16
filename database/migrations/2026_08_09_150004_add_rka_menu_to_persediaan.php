<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu "RKA" baru di Persediaan (2026-08-09) -- semua blocker skema sudah
 * beres (Rekening/Struktur Anggaran/Sumber Dana final, SSH digabung ke
 * `barang`, `pptk_id`+status disederhanakan, lihat FSD §9 v3.31-v3.32).
 * Standalone (sejajar Data Rekanan/Rekening), no_urut 6 (antara Struktur
 * Anggaran=5 & grup Master Barang=7).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->insert([
            'modul_id' => 2,
            'induk_id' => null,
            'kode' => 'psd.rka',
            'nama' => 'RKA',
            'nama_rute' => 'persediaan.rencana-anggaran.index',
            'ikon' => 'clipboard-document-list',
            'no_urut' => 6,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.rencana-anggaran.index')->delete();
    }
};
