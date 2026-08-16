<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $modulId = DB::table('modul')->where('kode', 'administrator')->value('id');
        $indukId = DB::table('menu')->where('kode', 'adm.sistem')->value('id');

        if (! $modulId || ! $indukId || DB::table('menu')->where('kode', 'adm.sistem.template_akses')->exists()) {
            return;
        }

        DB::table('menu')->insert([
            'modul_id' => $modulId,
            'induk_id' => $indukId,
            'kode' => 'adm.sistem.template_akses',
            'nama' => 'Template Akses',
            'nama_rute' => 'admin.template-akses.index',
            'ikon' => 'shield-check',
            'no_urut' => 5,
            'status_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('kode', 'adm.sistem.template_akses')->delete();
    }
};
