<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * FSD §8 backlog #1 — gantikan mapping warna hardcode per `kode` di
 * `modules/selector.blade.php` ($moduleColors) dgn kolom di DB, supaya
 * modul baru yg ditambah lewat Admin ▸ Modul Sistem bisa punya warna
 * sendiri tanpa perlu ubah kode Blade. Baris lama di-backfill pakai nilai
 * hex yg sama persis dgn mapping hardcode lama, supaya tidak ada
 * perubahan visual sama sekali begitu migrasi ini jalan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modul', function (Blueprint $table) {
            $table->string('warna', 7)->nullable()->after('ikon');
        });

        $mappingLama = [
            'administrator' => '#f97316',
            'anggaran'      => '#10b981',
            'pengadaan'     => '#f59e0b',
            'operasional'   => '#14b8a6',
            'laporan'       => '#8b5cf6',
        ];

        foreach ($mappingLama as $kode => $hex) {
            DB::table('modul')->where('kode', $kode)->update(['warna' => $hex]);
        }
    }

    public function down(): void
    {
        Schema::table('modul', function (Blueprint $table) {
            $table->dropColumn('warna');
        });
    }
};
