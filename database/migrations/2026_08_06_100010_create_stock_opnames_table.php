<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Stok opname - ringkasan saldo persediaan per periode, per OPD, per barang
        Schema::create('stok_opname', function (Blueprint $table) {
            $table->id();
            $table->string('no_dokumen', 100)->nullable();
            $table->date('tgl_dokumen')->nullable();
            $table->char('tahun_anggaran', 4)->nullable();
            $table->tinyInteger('bulan')->nullable();       // 1-12
            $table->foreignId('opd_id')->nullable()->constrained('opd');
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja');
            $table->foreignId('kode_rekening_id')->nullable()->constrained('kode_rekening');
            $table->string('nama_barang', 255)->nullable();
            $table->string('satuan', 50)->nullable();
            $table->decimal('harga_satuan', 18, 2)->nullable();
            $table->integer('qty_awal')->default(0);
            $table->decimal('nilai_awal', 18, 2)->default(0);
            $table->integer('qty_masuk')->default(0);
            $table->decimal('nilai_masuk', 18, 2)->default(0);
            $table->integer('qty_keluar')->default(0);
            $table->decimal('nilai_keluar', 18, 2)->default(0);
            $table->integer('qty_akhir')->default(0);      // qty_awal + qty_masuk - qty_keluar
            $table->decimal('nilai_akhir', 18, 2)->default(0);
            $table->string('jenis_barang', 100)->nullable();
            $table->foreignId('diposting_oleh')->nullable()->constrained('pengguna');
            $table->timestamp('diposting_pada')->nullable();
            $table->timestamps();

            $table->index(['tahun_anggaran', 'bulan', 'opd_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_opname');
    }
};
