<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menu "Kode Rekening Barang" & "Kode Anggaran" di grup Master Data (FSD
 * §6). Pola sama spt migrasi menu Data Pegawai (2026_08_08_100001) --
 * insert langsung, bukan lewat MenuSeeder::run() ulang.
 */
return new class extends Migration
{
    public function up(): void
    {
        $modulId = DB::table('modul')->where('kode', 'administrator')->value('id');
        $indukId = DB::table('menu')->where('kode', 'adm.master')->value('id');

        if (! $modulId || ! $indukId) {
            return;
        }

        $items = [
            [
                'kode' => 'adm.master.kode_rekening',
                'nama' => 'Kode Rekening Barang',
                'nama_rute' => 'admin.kode-rekening.index',
                'ikon' => 'clipboard-document-list',
                'no_urut' => 4,
            ],
            [
                'kode' => 'adm.master.kode_anggaran',
                'nama' => 'Kode Anggaran',
                'nama_rute' => 'admin.kode-anggaran.index',
                'ikon' => 'document-text',
                'no_urut' => 5,
            ],
        ];

        foreach ($items as $item) {
            if (DB::table('menu')->where('kode', $item['kode'])->exists()) {
                continue;
            }

            DB::table('menu')->insert(array_merge($item, [
                'modul_id' => $modulId,
                'induk_id' => $indukId,
                'status_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }

    public function down(): void
    {
        DB::table('menu')->whereIn('kode', ['adm.master.kode_rekening', 'adm.master.kode_anggaran'])->delete();
    }
};
