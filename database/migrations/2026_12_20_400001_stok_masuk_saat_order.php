<?php

use App\Models\PesananBarang;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stok masuk begitu Order disimpan (dulu: saat tahap 7). `stok_masuk_pada` mencegah hitung dobel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pesanan_barang', function (Blueprint $table) {
            $table->timestamp('stok_masuk_pada')->nullable()->after('status');
        });

        // Order selesai sudah pernah masuk stok di tahap 7.
        DB::table('pesanan_barang')->where('status', 'selesai')->update(['stok_masuk_pada' => now()]);

        // Order berjalan belum masuk stok: masukkan sekarang.
        DB::transaction(function () {
            foreach (PesananBarang::where('status', '!=', 'dibatalkan')->whereNull('stok_masuk_pada')->get() as $pesanan) {
                $pesanan->masukkanStok((int) ($pesanan->dibuat_oleh ?? DB::table('pengguna')->min('id')));
            }
        });
    }

    public function down(): void
    {
        // Stok yg sudah masuk tidak ditarik kembali.
        Schema::table('pesanan_barang', fn (Blueprint $table) => $table->dropColumn('stok_masuk_pada'));
    }
};
