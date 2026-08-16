<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `standar_harga` (SSH) DIGABUNG ke `barang` (2026-08-09, susulan) --
 * sumber datanya (import vs API) masih belum diputuskan user & tabelnya
 * masih 0 baris/tanpa UI (lihat doc-comment `StandarHarga` yg dihapus),
 * jadi drpd nunggu tanpa kepastian, user minta mulai dari `barang` yg
 * SUDAH ADA (master item gudang/stok) sbg sumber RKA jg -- "kalau
 * seandainya sudah final SSH tinggal kita sesuaikan" (bisa dipisah lagi
 * nanti kalau kebutuhan laporan SSH resmi per tahun jadi jelas).
 *
 * `rencana_anggaran_detail.harga_satuan` TETAP salinan (bukan baca live
 * dari `barang.harga`) -- pola sama spt sebelumnya, RKA yg sudah dibuat
 * gak ikut berubah kalau harga barang direvisi belakangan.
 *
 * Kedua tabel yg disentuh (`rencana_anggaran`+`rencana_anggaran_detail`)
 * masih 0 baris (belum ada UI entry RKA sama sekali) -- aman diubah
 * langsung, gak perlu migrasi data.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Index polos di rencana_anggaran_id DULU sblm dropUnique() -- unique
        // komposit lama (rencana_anggaran_id, standar_harga_id) itu satu2nya
        // index pendukung FK rencana_anggaran_id, MySQL nolak drop tanpa
        // index pengganti (pola sama spt migrasi FK-index sebelumnya).
        Schema::table('rencana_anggaran_detail', function (Blueprint $table) {
            $table->index('rencana_anggaran_id');
        });
        Schema::table('rencana_anggaran_detail', function (Blueprint $table) {
            $table->dropUnique('unik_rka_detail_barang');
            $table->dropConstrainedForeignId('standar_harga_id');

            $table->foreignId('barang_id')->after('rencana_anggaran_id')->constrained('barang');
            $table->unique(['rencana_anggaran_id', 'barang_id'], 'unik_rka_detail_barang');
        });

        Schema::dropIfExists('standar_harga');
    }

    public function down(): void
    {
        Schema::create('standar_harga', function (Blueprint $table) {
            $table->id();
            $table->char('tahun_anggaran', 4);
            $table->string('kode', 50);
            $table->string('nama', 255);
            $table->decimal('harga_satuan', 20, 2)->default(0);
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();

            $table->unique(['tahun_anggaran', 'kode']);
        });

        Schema::table('rencana_anggaran_detail', function (Blueprint $table) {
            $table->dropUnique('unik_rka_detail_barang');
            $table->dropConstrainedForeignId('barang_id');

            $table->foreignId('standar_harga_id')->after('rencana_anggaran_id')->constrained('standar_harga');
            $table->unique(['rencana_anggaran_id', 'standar_harga_id'], 'unik_rka_detail_barang');
        });
    }
};
