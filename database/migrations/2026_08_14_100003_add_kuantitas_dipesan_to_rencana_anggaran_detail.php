<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom cache -- akumulasi kuantitas yang sudah dipakai Order Barang AKTIF
 * (status != dibatalkan) dari baris RKA ini, dihitung ulang otomatis tiap
 * kali item Order ditambah/dibatalkan (pola SAMA PERSIS `hitungUlangRincian()`
 * yang sudah ada di `RencanaAnggaran\Index` -- SUM ulang dari sumber,
 * bukan diketik manual). `sisa_kuantitas` (= kuantitas - kuantitas_dipesan)
 * SENGAJA TIDAK disimpan sebagai kolom fisik -- dihitung via accessor
 * Model saja, supaya tidak ada 2 sumber kebenaran yang bisa drift.
 *
 * Dipakai sbg guard di form Order Barang: kuantitas yang dipesan pada 1
 * baris RKA tidak boleh melebihi sisa_kuantitas baris itu (guard per-
 * barang, TERPISAH dari guard per-RKA nilai rupiah vs pagu_anggaran).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rencana_anggaran_detail', function (Blueprint $table) {
            $table->decimal('kuantitas_dipesan', 15, 2)->default(0)->after('kuantitas');
        });
    }

    public function down(): void
    {
        Schema::table('rencana_anggaran_detail', function (Blueprint $table) {
            $table->dropColumn('kuantitas_dipesan');
        });
    }
};
