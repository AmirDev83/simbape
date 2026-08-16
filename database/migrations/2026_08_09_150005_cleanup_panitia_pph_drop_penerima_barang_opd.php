<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Susulan diskusi Panitia Penerima Barang (2026-08-09): `panitia_pph`
 * (Panitia Pemeriksa Hasil Pekerjaan, dari sisa skema Fase 1) DIKONFIRMASI
 * user SAMA PERSIS dgn kebutuhan "Panitia Penerima Barang" utk BAP serah
 * terima -- PPHP di istilah resmi pengadaan (Perpres 16/2018) memang
 * mencakup pemeriksaan barang, bukan cuma pekerjaan/jasa. Jadi TIDAK ada
 * tabel baru, cuma dipakai ulang + dirapikan:
 *
 * 1. `panitia_pph_anggota.nip`/`nama` (kolom teks mentah) DIHAPUS -- ini
 *    sisa desain lama SEBELUM prinsip "rujuk ke `pegawai` via FK, jangan
 *    simpan nama/NIP mentah" dipakukan (lihat FSD §6.1c v1.2, "data ikut
 *    otomatis lewat relasi, tidak bisa basi"). `pegawai_id` diwajibkan
 *    NOT NULL (sebelumnya nullable+SET NULL, longgar krn didesain waktu
 *    kolom nama/nip masih ada sbg fallback -- sekarang fallback itu gak
 *    ada lagi, jadi harus wajib py pegawai).
 * 2. `penerima_barang_opd` (tabel lama utk daftar individu bebas "boleh
 *    terima barang", BUKAN panitia formal) DIHAPUS TOTAL -- dikonfirmasi
 *    user gak dipakai lagi, konsepnya sudah tercakup oleh Panitia Penerima
 *    Barang yg formal. Belum pernah ada UI/baris data (0 baris), aman.
 *
 * Kedua tabel yg disentuh masih 0 baris -- aman diubah langsung.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('panitia_pph_anggota', function (Blueprint $table) {
            $table->dropColumn(['nip', 'nama']);
            $table->dropConstrainedForeignId('pegawai_id');
        });

        Schema::table('panitia_pph_anggota', function (Blueprint $table) {
            $table->foreignId('pegawai_id')->after('panitia_pph_id')->constrained('pegawai')->cascadeOnDelete();
        });

        Schema::dropIfExists('penerima_barang_opd');
    }

    public function down(): void
    {
        Schema::create('penerima_barang_opd', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opd_id')->constrained('opd');
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja');
            $table->foreignId('pegawai_id')->constrained('pegawai');
            $table->boolean('status_aktif')->default(true);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna');
            $table->timestamps();
        });

        Schema::table('panitia_pph_anggota', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pegawai_id');
        });

        Schema::table('panitia_pph_anggota', function (Blueprint $table) {
            $table->foreignId('pegawai_id')->nullable()->after('panitia_pph_id')->constrained('pegawai')->nullOnDelete();
            $table->string('nip', 30)->nullable();
            $table->string('nama');
        });
    }
};
