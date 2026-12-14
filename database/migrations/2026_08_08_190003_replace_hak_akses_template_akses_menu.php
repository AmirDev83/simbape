<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Susulan perombakan Level (2026-08-08): hapus menu "Hak Akses" (halaman
 * centang manual per-orang, tidak dipakai lagi -- sistem Level otomatis
 * gantikan), ganti menu "Template Akses" jadi "Kelola Level" mengarah ke
 * route baru. Drop tabel `template_akses*` -- datanya sudah dipindah
 * lengkap ke `level`/`level_modul`/`level_menu` di migrasi
 * `2026_08_08_190001`, menyimpan tabel lama cuma bikin bingung (2 salinan
 * data yg sama). Tabel `akses_modul_pengguna`/`akses_menu_pengguna`
 * SENGAJA TIDAK didrop (beda kasus) -- dibiarkan sbg arsip riwayat grant
 * per-orang yg pernah ada sebelum perombakan ini, walau sudah tidak
 * dibaca kode manapun lagi.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->where('kode', 'adm.sistem.hak_akses')->delete();

        // Fresh install: MenuSeeder (versi terkini) sudah langsung bikin menu level -- buang yg lama saja
        if (DB::table('menu')->where('kode', 'adm.sistem.level')->exists()) {
            DB::table('menu')->where('kode', 'adm.sistem.template_akses')->delete();
        }

        DB::table('menu')->where('kode', 'adm.sistem.template_akses')->update([
            'kode' => 'adm.sistem.level',
            'nama' => 'Kelola Level',
            'nama_rute' => 'admin.level.index',
            'ikon' => 'shield-check',
            'updated_at' => now(),
        ]);

        Schema::dropIfExists('template_akses_menu');
        Schema::dropIfExists('template_akses_modul');
        Schema::dropIfExists('template_akses');
    }

    public function down(): void
    {
        // Tidak praktis dikembalikan (data template_akses sudah digabung
        // ke level) -- kalau perlu rollback total, restore dari backup DB.
    }
};
