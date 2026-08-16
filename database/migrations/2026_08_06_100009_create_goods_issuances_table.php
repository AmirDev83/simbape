<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Header transaksi pengeluaran / penyaluran barang persediaan
        Schema::create('pengeluaran_barang', function (Blueprint $table) {
            $table->id();
            $table->string('no_transaksi', 50)->unique();
            $table->enum('jenis_pengeluaran', ['pemakaian', 'reklasifikasi', 'pengembalian']);
            $table->string('no_dokumen', 100)->nullable();
            $table->date('tgl_dokumen')->nullable();
            $table->foreignId('opd_id')->constrained('opd');
            $table->foreignId('unit_kerja_id')->constrained('unit_kerja');
            $table->foreignId('pemberi_id')->nullable()->constrained('pegawai');
            $table->string('nama_penerima', 150)->nullable();
            $table->string('unit_penerima', 150)->nullable();
            $table->foreignId('pejabat_id')->nullable()->constrained('pegawai');
            $table->foreignId('pptk_id')->nullable()->constrained('pengguna');
            $table->string('no_berita_acara', 100)->nullable();
            $table->date('tgl_berita_acara')->nullable();
            $table->decimal('total_nilai', 18, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->string('path_dokumen', 255)->nullable();
            $table->char('hash_dokumen', 64)->nullable();
            $table->enum('status', ['draft', 'terverifikasi'])->default('draft');
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('pengguna');
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna');
            $table->timestamps();

            $table->index('status');
            $table->index(['opd_id', 'unit_kerja_id']);
        });

        // Detail item per pengeluaran barang
        Schema::create('item_pengeluaran_barang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengeluaran_id')->constrained('pengeluaran_barang')->onDelete('cascade');
            $table->foreignId('kode_rekening_id')->nullable()->constrained('kode_rekening');
            $table->string('nama_barang', 255);
            $table->string('satuan', 50)->nullable();
            $table->decimal('harga_satuan', 18, 2)->default(0);
            $table->integer('jumlah')->default(0);
            $table->decimal('total_harga', 18, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_pengeluaran_barang');
        Schema::dropIfExists('pengeluaran_barang');
    }
};
