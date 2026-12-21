<?php

use App\Models\PesananBarang;
use App\Support\PenandaTangan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pegawai', fn (Blueprint $t) => $t->softDeletes());
        Schema::table('pesanan_barang', fn (Blueprint $t) => $t->json('penanda_tangan')->nullable());

        // Order yang sudah selesai dikunci ke pejabat yang tercatat sekarang.
        foreach (PesananBarang::where('status', 'selesai')->get() as $pesanan) {
            PenandaTangan::simpan($pesanan);
        }
    }

    public function down(): void
    {
        Schema::table('pegawai', fn (Blueprint $t) => $t->dropSoftDeletes());
        Schema::table('pesanan_barang', fn (Blueprint $t) => $t->dropColumn('penanda_tangan'));
    }
};
