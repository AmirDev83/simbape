<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Link Kode Rekening Barang -> Kode Anggaran (mirip `ms_akun8.kd_rek` di
 * sistem lama) -- tiap item barang level daun (level 8) bisa ditandai
 * pos belanja default-nya (mis. "Kertas HVS" -> "5.1.02.01.01.0025
 * Belanja Alat/Bahan Kegiatan Kantor"), supaya laporan bisa dicocokkan
 * ke kode anggaran OPD tanpa isi manual tiap transaksi. Nullable & tidak
 * dibatasi ke level 8 secara skema (validasi level ada di
 * Livewire\Administrator\KodeRekening\Index) -- kedua tabel ini TETAP
 * global, TIDAK terikat opd_id (dikonfirmasi user 2026-08-08, lihat FSD
 * §6.1 -- katalog barang & Bagan Akun Standar sama utk semua OPD, yang
 * OPD-scoped itu transaksinya, bukan master-nya).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kode_rekening', function (Blueprint $table) {
            $table->foreignId('kode_anggaran_id')->nullable()->after('satuan')->constrained('kode_anggaran')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('kode_rekening', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kode_anggaran_id');
        });
    }
};
