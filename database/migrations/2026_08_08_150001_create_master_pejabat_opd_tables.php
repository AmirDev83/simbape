<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master Pejabat & Penugasan per OPD (FSD §6.1c), 3 struktur dari
 * permintaan user (referensi layar lama "Setting Data Pejabat"):
 *
 * A. `pejabat_opd` -- single-holder per peran (Pejabat TTD/Pengurus
 *    Barang/PPK/Bendahara), riwayat via SK, 1 baris aktif per (opd_id,
 *    peran) divalidasi APLIKASI bukan unique DB (biar riwayat lama
 *    status_aktif=false tetap tersimpan).
 *    ⚠️ `peran` SENGAJA string bebas (bukan MySQL ENUM) supaya extensible
 *    tanpa migrasi baru -- FSD mencatat daftar peran final BELUM
 *    dikonfirmasi user lengkap (mis. apakah "Pejabat Penatausahaan" dari
 *    BRIEF §2.3 termasuk peran terpisah di sini). Divalidasi di Livewire
 *    pakai whitelist const, gampang ditambah pas dikonfirmasi nanti.
 *
 * B. `panitia_pph` (header SK) + `panitia_pph_anggota` (detail, snapshot
 *    nip/nama supaya riwayat SK lama tidak berubah kalau master pegawai
 *    diedit belakangan).
 *
 * C. `penerima_barang_opd` -- pivot kuratif multi-holder (boleh > 1
 *    aktif per OPD, beda dari tabel A yg tunggal per peran).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pejabat_opd', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opd_id')->constrained('opd')->onDelete('cascade');
            $table->string('peran', 50);
            $table->foreignId('pegawai_id')->nullable()->constrained('pegawai')->onDelete('set null');
            $table->string('jabatan_tampil', 255)->nullable();
            $table->string('no_sk', 100)->nullable();
            $table->date('tgl_sk')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_berakhir')->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna')->onDelete('set null');
            $table->timestamps();

            $table->index(['opd_id', 'peran', 'status_aktif']);
        });

        Schema::create('panitia_pph', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opd_id')->constrained('opd')->onDelete('cascade');
            $table->string('no_sk', 100)->nullable();
            $table->date('tgl_sk')->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('panitia_pph_anggota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('panitia_pph_id')->constrained('panitia_pph')->onDelete('cascade');
            $table->foreignId('pegawai_id')->nullable()->constrained('pegawai')->onDelete('set null');
            $table->string('nip', 30)->nullable();
            $table->string('nama', 255);
            $table->enum('jabatan_panitia', ['ketua', 'sekretaris', 'anggota']);
            $table->unsignedInteger('no_urut')->default(0);
            $table->timestamps();
        });

        Schema::create('penerima_barang_opd', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opd_id')->constrained('opd')->onDelete('cascade');
            $table->foreignId('pegawai_id')->constrained('pegawai')->onDelete('cascade');
            $table->boolean('status_aktif')->default(true);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna')->onDelete('set null');
            $table->timestamps();

            $table->unique(['opd_id', 'pegawai_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penerima_barang_opd');
        Schema::dropIfExists('panitia_pph_anggota');
        Schema::dropIfExists('panitia_pph');
        Schema::dropIfExists('pejabat_opd');
    }
};
