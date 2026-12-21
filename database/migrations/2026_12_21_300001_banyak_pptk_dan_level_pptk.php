<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1) Satu OPD/UPT boleh punya lebih dari 1 PPTK (jabatan 'ppk'); jabatan lain tetap 1 (dijaga kode).
 * 2) Level login "PPTK": hanya melihat Data RKA.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_pengurus_pekerjaan', function (Blueprint $table) {
            // Index baru dibuat dulu supaya FK opd_id tetap punya index.
            $table->unique(['opd_id', 'unit_kerja_id_key', 'jabatan', 'pegawai_id'], 'unik_pengurus_per_pegawai');
            $table->dropUnique('unik_data_pengurus_pekerjaan');
        });

        $level = DB::table('level')->whereIn('nama', ['PPTK', 'Pejabat Pelaksana Teknis Kegiatan (PPTK)'])->first();
        $isi = ['nama' => 'PPTK', 'deskripsi' => 'Hanya melihat Data RKA yang ditugaskan kepadanya', 'tipe_scope' => 'scoped', 'updated_at' => now()];
        if ($level) {
            DB::table('level')->where('id', $level->id)->update($isi);
            $levelId = $level->id;
        } else {
            $levelId = DB::table('level')->insertGetId($isi + ['created_at' => now()]);
        }

        DB::table('level_menu')->where('level_id', $levelId)->delete();
        DB::table('level_modul')->where('level_id', $levelId)->delete();

        $menu = DB::table('menu')->where('kode', 'psd.rka')->first();
        if ($menu) {
            DB::table('level_modul')->insert(['level_id' => $levelId, 'modul_id' => $menu->modul_id]);
            DB::table('level_menu')->insert(['level_id' => $levelId, 'menu_id' => $menu->id, 'boleh_lihat' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('data_pengurus_pekerjaan', function (Blueprint $table) {
            $table->unique(['opd_id', 'unit_kerja_id_key', 'jabatan'], 'unik_data_pengurus_pekerjaan');
            $table->dropUnique('unik_pengurus_per_pegawai');
        });
    }
};
