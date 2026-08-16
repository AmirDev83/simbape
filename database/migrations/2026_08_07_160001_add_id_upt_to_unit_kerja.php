<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * apisimak diperbaiki 2026-08-07: `kode` UPT ternyata level per-kecamatan/
 * induk (1 kode dipakai ratusan unit sekaligus, bukan ID unik per-unit --
 * dibuktikan lewat data produksi), jadi TIDAK BISA dipakai sbg pengenal
 * filter pegawai per-UPT. Field baru `id_upt` (ID unik per-unit) ditambah
 * di respons GET /api/v1/sync/opd-upt (baris jenis=upt) khusus utk
 * keperluan ini -- lihat ApisimakSyncService::daftarPegawaiByEntitas().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->string('id_upt', 30)->nullable()->unique()->after('apisimak_id');
        });
    }

    public function down(): void
    {
        Schema::table('unit_kerja', function (Blueprint $table) {
            $table->dropColumn('id_upt');
        });
    }
};
