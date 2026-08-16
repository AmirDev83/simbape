<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Berita Acara Stok Opname (2026-08-15, "Fase 3" yg sebelumnya ditunda,
 * sekarang dieksekusi) -- proses hitung fisik gudang dibanding "Sisa
 * Menurut Buku" (sistem), hasilnya "Selisih", format identik
 * `docs/STOCK OPNAME.xlsx`. Lihat memory session "laporan-persediaan-design".
 *
 * BEDA dari 4 laporan sebelumnya -- ini bukan baca-doang, MENYESUAIKAN
 * stok sistem (`stok_opname`) begitu BA diselesaikan (`selesai`), pakai
 * `StokOpname::upsertMutasi()` yang sama (arah 'masuk' kalau fisik LEBIH
 * dari buku, 'keluar' kalau KURANG) -- 1 sumber logic mutasi, konsisten
 * dgn Pengadaan/Hibah/Pemakaian.
 *
 * `sisa_buku` DISNAPSHOT ulang persis sebelum `selesai()` (bukan pas item
 * ditambah ke draft) -- supaya selisih dihitung dari kondisi TERKINI, jaga2
 * ada transaksi lain masuk/keluar di antara draft dibuat & diselesaikan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stok_opname_fisik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opd_id')->constrained('opd');
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja');
            $table->string('no_transaksi', 50)->unique();
            $table->date('tgl_opname');
            $table->foreignId('pengurus_barang_id')->constrained('pegawai');
            $table->string('pangkat_golongan', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->enum('status', ['draft', 'selesai'])->default('draft');
            $table->foreignId('diselesaikan_oleh')->nullable()->constrained('pengguna');
            $table->timestamp('diselesaikan_pada')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna');
            $table->timestamps();

            $table->index(['opd_id', 'unit_kerja_id', 'status']);
        });

        Schema::create('item_stok_opname_fisik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stok_opname_fisik_id')->constrained('stok_opname_fisik')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang');
            $table->decimal('sisa_buku', 15, 2)->default(0);
            $table->decimal('sisa_fisik', 15, 2)->default(0);
            $table->decimal('harga_satuan', 18, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        $laporanId = DB::table('menu')->where('kode', 'psd.laporan')->value('id');

        DB::table('menu')->insert([
            'modul_id' => 2,
            'induk_id' => $laporanId,
            'kode' => 'psd.laporan.berita_acara_stok_opname',
            'nama' => 'Berita Acara Stok Opname',
            'nama_rute' => 'persediaan.berita-acara-stok-opname.index',
            'ikon' => 'clipboard-document-check',
            'no_urut' => 5,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.berita-acara-stok-opname.index')->delete();
        Schema::dropIfExists('item_stok_opname_fisik');
        Schema::dropIfExists('stok_opname_fisik');
    }
};
