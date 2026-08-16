<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rombak `penerimaan_barang`/`item_penerimaan_barang` (skema bootstrap
 * 2026-08-06, dibuat SEBELUM Rekanan/RKA/Pengadaan ada) jadi khusus
 * **Penerimaan Hibah** -- dikonfirmasi user 2026-08-15:
 *
 * - "Penerimaan Belanja (APBD)" DIHAPUS dari cakupan menu ini -- sudah
 *   digantikan TOTAL oleh tahap 7 Pengadaan (BAP Penyerahan Barang, sudah
 *   menambah stok_opname dgn Rekanan+RKA+guard yg benar). Kolom
 *   `jenis_penerimaan` jadi tidak perlu (SELALU hibah).
 * - Rekanan (pemberi hibah) WAJIB dari master `rekanan` (`rekanan_id` FK)
 *   -- BUKAN teks bebas (`nama_rekanan`/`pimpinan_rekanan`/`alamat_rekanan`
 *   lama, dihapus).
 * - `pptk_id` (FK ke `pengguna`, pola lama) & `pejabat_id` dihapus --
 *   TIDAK relevan utk Hibah (bukan proses anggaran/PPTK). Alur cukup:
 *   Pengurus Barang input (draft) -> Pejabat Penatausahaan Barang
 *   verifikasi (`boleh_verifikasi` di `level_menu`, pola generik yg sudah
 *   ada di app ini, BUKAN kolom FK peran baru).
 *
 * `item_penerimaan_barang`: `nama_barang`/`satuan` (denormalisasi lama)
 * dihapus -- dibaca via relasi `barang()` (master Barang SUDAH cukup
 * lengkap sekarang, beda dari kondisi 2026-08-06). `jumlah`/`total_harga`
 * di-rename `kuantitas`(desimal, konsisten dgn `ItemPesananBarang`)/
 * `subtotal`.
 *
 * Kedua tabel masih 0 baris (belum pernah ada UI) -- aman diubah langsung,
 * tidak perlu migrasi data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penerimaan_barang', function (Blueprint $table) {
            $table->dropColumn(['jenis_penerimaan', 'nama_rekanan', 'pimpinan_rekanan', 'alamat_rekanan']);
            $table->dropConstrainedForeignId('pejabat_id');
            $table->dropConstrainedForeignId('pptk_id');
        });

        Schema::table('penerimaan_barang', function (Blueprint $table) {
            $table->foreignId('rekanan_id')->after('unit_kerja_id')->constrained('rekanan');
        });

        Schema::table('item_penerimaan_barang', function (Blueprint $table) {
            $table->dropColumn(['nama_barang', 'satuan']);
            $table->renameColumn('jumlah', 'kuantitas');
            $table->renameColumn('total_harga', 'subtotal');
        });

        Schema::table('item_penerimaan_barang', function (Blueprint $table) {
            $table->decimal('kuantitas', 15, 2)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('item_penerimaan_barang', function (Blueprint $table) {
            $table->integer('kuantitas')->default(0)->change();
        });

        Schema::table('item_penerimaan_barang', function (Blueprint $table) {
            $table->renameColumn('kuantitas', 'jumlah');
            $table->renameColumn('subtotal', 'total_harga');
            $table->string('nama_barang', 255)->nullable();
            $table->string('satuan', 50)->nullable();
        });

        Schema::table('penerimaan_barang', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rekanan_id');
        });

        Schema::table('penerimaan_barang', function (Blueprint $table) {
            $table->enum('jenis_penerimaan', ['apbd', 'hibah'])->default('hibah');
            $table->string('nama_rekanan', 150)->nullable();
            $table->string('pimpinan_rekanan', 150)->nullable();
            $table->string('alamat_rekanan', 255)->nullable();
            $table->foreignId('pejabat_id')->nullable()->constrained('pegawai');
            $table->foreignId('pptk_id')->nullable()->constrained('pengguna');
        });
    }
};
