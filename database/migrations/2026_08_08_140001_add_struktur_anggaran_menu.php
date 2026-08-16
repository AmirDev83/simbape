<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $modulId = DB::table('modul')->where('kode', 'administrator')->value('id');
        $indukId = DB::table('menu')->where('kode', 'adm.master')->value('id');

        if (! $modulId || ! $indukId || DB::table('menu')->where('kode', 'adm.master.struktur_anggaran')->exists()) {
            return;
        }

        DB::table('menu')->insert([
            'modul_id' => $modulId,
            'induk_id' => $indukId,
            'kode' => 'adm.master.struktur_anggaran',
            'nama' => 'Struktur Anggaran',
            'nama_rute' => 'admin.struktur-anggaran.index',
            'ikon' => 'chart-bar',
            'no_urut' => 6,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('kode', 'adm.master.struktur_anggaran')->delete();
    }
};
