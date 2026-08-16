<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pemakaian Barang (2026-08-15) -- menu pertama modul Operasional (Persediaan),
 * distribusi barang dari gudang OPD/UPT ke Ruangan (unit internal) tujuan.
 * Lihat memory session "operasional-penyaluran-design" utk desain lengkap.
 *
 * Keputusan final (dikonfirmasi user 2026-08-15):
 * - 1 TAHAP saja (draft -> terverifikasi), sama pola Penerimaan Hibah --
 *   BUKAN 2 tahap (tanpa alur permintaan barang formal dulu).
 * - Penerima = PIC pegawai spesifik via dropdown (`penerima_id`, WAJIB),
 *   BUKAN cuma nama Ruangan tanpa individu.
 * - `ruangan_id` WAJIB -- tujuan distribusi (beda dari Penerimaan Hibah yg
 *   gak py kolom ini sama sekali, krn arahnya barang MASUK bukan KELUAR).
 * - Barang dipilih HANYA dari yg py stok tersedia (`stok_opname` qty_akhir
 *   >0 di OPD/UPT ybs) -- BEDA dari Penerimaan Hibah yg bebas pilih semua
 *   barang aktif, krn ini KELUAR (barangnya harus benar2 ada fisiknya).
 * - `no_dokumen`/`tgl_dokumen` SENGAJA nullable (opsional) -- beda dari
 *   Penerimaan Hibah yg wajib py Surat Hibah dari pihak luar; Pemakaian
 *   murni internal, referensi surat permintaan (kalau ada) opsional saja.
 * - TIDAK ADA upload dokumen (beda dari Penerimaan Hibah) -- gak ada bukti
 *   eksternal yg perlu disimpan utk transaksi internal spt ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemakaian_barang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opd_id')->constrained('opd');
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja');
            $table->foreignId('ruangan_id')->constrained('ruangan');
            $table->string('no_transaksi', 50)->unique();
            $table->string('no_dokumen', 100)->nullable();
            $table->date('tgl_dokumen')->nullable();
            $table->foreignId('penerima_id')->constrained('pegawai');
            $table->text('keterangan')->nullable();
            $table->decimal('total_nilai', 18, 2)->default(0);
            $table->enum('status', ['draft', 'terverifikasi'])->default('draft');
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('pengguna');
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna');
            $table->timestamps();

            $table->index(['opd_id', 'unit_kerja_id', 'status']);
        });

        Schema::create('item_pemakaian_barang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pemakaian_id')->constrained('pemakaian_barang')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang');
            $table->decimal('kuantitas', 15, 2);
            $table->decimal('harga_satuan', 18, 2);
            $table->decimal('subtotal', 18, 2);
            $table->timestamps();
        });

        DB::table('menu')->insert([
            'modul_id' => 2,
            'induk_id' => null,
            'kode' => 'psd.pemakaian_barang',
            'nama' => 'Pemakaian Barang',
            'nama_rute' => 'persediaan.pemakaian-barang.index',
            'ikon' => 'clipboard-document-check',
            'no_urut' => 9,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.pemakaian-barang.index')->delete();
        Schema::dropIfExists('item_pemakaian_barang');
        Schema::dropIfExists('pemakaian_barang');
    }
};
