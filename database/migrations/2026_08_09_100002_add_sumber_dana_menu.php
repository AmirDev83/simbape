<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu "Sumber Dana" di Administrator > Master Data (2026-08-09, susulan
 * RKA format SIPD). Sejajar Kode Anggaran/Struktur Anggaran (induk_id=16).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->insert([
            'modul_id' => 1,
            'induk_id' => DB::table('menu')->where('kode', 'adm.master')->value('id'),
            'kode' => 'adm.master.sumber_dana',
            'nama' => 'Sumber Dana',
            'nama_rute' => 'admin.sumber-dana.index',
            'ikon' => 'banknotes',
            'no_urut' => 7,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'admin.sumber-dana.index')->delete();
    }
};
