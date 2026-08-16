<?php

use Illuminate\Database\Migrations\Migration;

/**
 * ⚠️ DINETRALKAN 2026-08-08 (susulan) -- migrasi ini tadinya `Schema::create('kode_rekening', ...)`,
 * TAPI ternyata duplikat dari `2026_08_06_100004_create_account_codes_table.php` yang sudah
 * membuat tabel yang sama sejak awal proyek (batch 1). Keduanya sempat sama-sama tercatat
 * "sudah jalan" di tabel `migrations` DB ini (kemungkinan tabelnya sempat di-drop manual di
 * luar migrasi lalu file ini jalan ulang tanpa error) -- tapi kalau `migrate:fresh` dicoba dari
 * nol, migrasi ini akan GAGAL (`Table 'kode_rekening' already exists`) karena
 * `2026_08_06_100004` jalan duluan. Dinetralkan jadi no-op supaya fresh install tidak patah.
 *
 * Konsep "Kode Rekening Barang" (hierarki 8 level) itu sendiri sudah DIGANTI TOTAL jadi 2 tabel
 * flat `jenis_barang`+`barang` (keputusan user 2026-08-08 -- 8 level ala Bagan Akun Standar
 * dianggap kurang sesuai utk app persediaan, bukan app keuangan pemda). Lihat migrasi
 * `2026_08_08_230001_replace_kode_rekening_with_jenis_barang.php` & FSD §6.1d v3.6.
 */
return new class extends Migration
{
    public function up(): void
    {
        // no-op -- lihat catatan di atas
    }

    public function down(): void
    {
        // no-op
    }
};
