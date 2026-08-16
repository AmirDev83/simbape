<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $modulId = DB::table('modul')->where('kode', 'administrator')->value('id');
        $indukId = DB::table('menu')->where('kode', 'adm.master')->value('id');

        if (! $modulId || ! $indukId || DB::table('menu')->where('kode', 'adm.master.pejabat_opd')->exists()) {
            return;
        }

        DB::table('menu')->insert([
            'modul_id' => $modulId,
            'induk_id' => $indukId,
            'kode' => 'adm.master.pejabat_opd',
            'nama' => 'Master Pejabat OPD',
            'nama_rute' => 'admin.pejabat-opd.index',
            'ikon' => 'user-circle',
            'no_urut' => 7,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('kode', 'adm.master.pejabat_opd')->delete();
    }
};
