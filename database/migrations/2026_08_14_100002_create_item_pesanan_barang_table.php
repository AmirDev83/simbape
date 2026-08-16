<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Detail barang per Order Barang -- barang WAJIB dipilih dari
 * `rencana_anggaran_detail` milik RKA yang direferensikan `pesanan_barang`
 * yang sama (checklist), BUKAN input bebas / bukan pilih langsung dari
 * master `barang`.
 *
 * `harga_satuan` di sini = harga ORDER (default disalin dari
 * `rencana_anggaran_detail.harga_satuan` saat baris dibuat, TAPI operator
 * bisa mengubahnya -- harga riil rekanan saat pesan bisa beda dari harga
 * acuan RKA). Harga RKA tetap bisa dibandingkan lewat relasi
 * `rencanaAnggaranDetail`, TIDAK disalin ulang ke kolom lain di sini
 * (hindari 2 sumber kebenaran).
 *
 * `barang_id` SENGAJA disimpan redundan (bisa juga ditarik lewat
 * `rencanaAnggaranDetail.barang_id`) -- supaya laporan "1 barang -> kemana
 * saja order-nya" lintas RKA/OPD/tahun bisa query langsung
 * `WHERE barang_id = X` tanpa join berat ke rencana_anggaran_detail dulu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_pesanan_barang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_barang_id')->constrained('pesanan_barang')->cascadeOnDelete();
            $table->foreignId('rencana_anggaran_detail_id')->constrained('rencana_anggaran_detail');
            $table->foreignId('barang_id')->constrained('barang');
            $table->decimal('kuantitas', 15, 2);
            $table->decimal('harga_satuan', 20, 2); // harga ORDER, bisa beda dari harga RKA
            $table->decimal('subtotal', 20, 2);
            $table->timestamps();

            $table->unique(['pesanan_barang_id', 'rencana_anggaran_detail_id'], 'unik_item_pesanan_barang');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_pesanan_barang');
    }
};
