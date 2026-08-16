<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu baru "Data Pegawai" di grup Master Data (FSD §6.1b — halaman CRUD
 * berdiri sendiri, sebelumnya cuma bisa nambah pegawai dari form lain).
 * Ditulis sbg migrasi (bukan lewat MenuSeeder::run() ulang) krn seeder itu
 * insertGetId polos tanpa upsert -- jalanin ulang bakal duplikat semua
 * menu lain juga.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('menu')->where('kode', 'adm.master.pegawai')->exists()) {
            return;
        }

        $modulId = DB::table('modul')->where('kode', 'administrator')->value('id');
        $indukId = DB::table('menu')->where('kode', 'adm.master')->value('id');

        if (! $modulId || ! $indukId) {
            return;
        }

        DB::table('menu')->insert([
            'modul_id'     => $modulId,
            'induk_id'     => $indukId,
            'kode'         => 'adm.master.pegawai',
            'nama'         => 'Data Pegawai',
            'nama_rute'    => 'admin.pegawai.index',
            'ikon'         => 'user-group',
            'no_urut'      => 3,
            'status_aktif' => true,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('kode', 'adm.master.pegawai')->delete();
    }
};
