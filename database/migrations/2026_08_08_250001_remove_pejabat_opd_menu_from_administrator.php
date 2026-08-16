<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Hapus menu "Master Pejabat OPD" dari modul Administrator (keputusan
 * user 2026-08-08: pemahaman sebelumnya soal alur data pejabat salah,
 * halaman ini dihapus total dari Administrator, bukan sekadar
 * dijadikan read-only lagi). `Administrator\PejabatOpd\Index` + view +
 * route sudah dihapus dari kode di commit yang sama.
 *
 * Tabel `pejabat_opd`/`panitia_pph`/`panitia_pph_anggota`/
 * `penerima_barang_opd` (+ kolom `unit_kerja_id` yang baru ditambah)
 * TIDAK dihapus -- skema ini masih rencana dipakai `Persediaan\
 * DataPejabat\Index` nanti begitu modul Persediaan mulai dibangun.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->where('kode', 'adm.master.pejabat_opd')->delete();
    }

    public function down(): void
    {
        $modulId = DB::table('modul')->where('kode', 'administrator')->value('id');
        $indukId = DB::table('menu')->where('kode', 'adm.master')->value('id');

        if ($modulId && $indukId) {
            DB::table('menu')->insert([
                'modul_id' => $modulId,
                'induk_id' => $indukId,
                'kode' => 'adm.master.pejabat_opd',
                'nama' => 'Master Pejabat OPD',
                'nama_rute' => 'admin.pejabat-opd.index',
                'ikon' => 'identification',
                'no_urut' => 7,
                'status_aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
};
