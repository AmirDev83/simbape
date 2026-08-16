<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ruangan (2026-08-15) -- master data unit internal OPD/UPT (mis. "Ruang
 * Kepegawaian", "Ruang Sekretariat") sebagai TUJUAN distribusi barang di
 * modul Operasional (Pemakaian/Penyaluran, belum dibangun sesi ini).
 *
 * Sengaja dinamai "Ruangan", BUKAN "Bidang" -- dikonfirmasi user 2026-08-15
 * krn "Bidang" sudah dipakai utk konsep lain (Bidang Urusan, klasifikasi
 * anggaran Permendagri 90/2019, lihat `StrukturAnggaran`) dan berpotensi
 * rancu kalau nanti ada laporan integrasi yang benar2 pakai istilah "Bidang"
 * dari sumber lain (mis. `id_unitkerja` apisimak, lihat catatan CLAUDE.md
 * "id_unitkerja di payload pegawai adalah Bidang internal, bukan UPT").
 *
 * Master MANUAL (dikonfirmasi user), BUKAN sinkron apisimak -- lebih cepat
 * dibangun & tidak bergantung kelengkapan data eksternal yang belum tentu
 * konsisten di semua OPD.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ruangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opd_id')->constrained('opd');
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja');
            $table->string('kode', 50)->nullable();
            $table->string('nama', 150);
            $table->boolean('status_aktif')->default(true);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna');
            $table->timestamps();

            $table->index(['opd_id', 'unit_kerja_id']);
        });

        $konfigurasiId = DB::table('menu')->where('kode', 'psd.konfigurasi')->value('id');

        DB::table('menu')->insert([
            'modul_id' => 2,
            'induk_id' => $konfigurasiId,
            'kode' => 'psd.konfigurasi.ruangan',
            'nama' => 'Data Ruangan',
            'nama_rute' => 'persediaan.ruangan.index',
            'ikon' => 'building-office-2',
            'no_urut' => 4,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.ruangan.index')->delete();
        Schema::dropIfExists('ruangan');
    }
};
