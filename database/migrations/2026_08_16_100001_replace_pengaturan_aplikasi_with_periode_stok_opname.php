<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dikoreksi user 2026-08-16: "Pengaturan Aplikasi" (nama aplikasi/kontak/dst)
 * TIDAK PERNAH dibaca kode manapun selain Periode Stok Opname yg baru
 * ditambah -- dicek langsung (grep seluruh app/resources/routes), 0
 * pemakaian lain. Tabel `pengaturan_aplikasi` (generik key-value, cuma 2
 * baris terisi -- periode stok opname) DIHAPUS TOTAL, diganti tabel
 * KHUSUS `periode_stok_opname` (1 baris per TAHUN, bukan 1 pasang tanggal
 * global yg gampang ketimpa) + kolom `status` (Buka/Tutup manual override
 * Admin, TERPISAH dari cek rentang tanggal -- dua-duanya harus benar biar
 * "aktif": status='buka' DAN hari ini di dalam rentang tanggal).
 *
 * `Administrator\Pengaturan\Index` (route/menu `admin.pengaturan.index`,
 * TIDAK diubah -- SENGAJA reuse menu yg sama, bukan bikin baru) isinya
 * digantikan TOTAL jadi CRUD Periode Stok Opname per tahun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('pengaturan_aplikasi');

        Schema::create('periode_stok_opname', function (Blueprint $table) {
            $table->id();
            $table->char('tahun', 4)->unique();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->enum('status', ['buka', 'tutup'])->default('buka');
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periode_stok_opname');

        Schema::create('pengaturan_aplikasi', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 100)->unique();
            $table->text('nilai')->nullable();
            $table->string('kelompok', 50)->default('umum');
        });
    }
};
