<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Konsolidasi menu (2026-08-09, dikonfirmasi user): Kode Anggaran, Struktur
 * Anggaran, Sumber Dana, dan grup Master Barang (Jenis Barang+Barang)
 * PINDAH TOTAL dari Administrator ke Persediaan -- Super Admin/Admin tetap
 * bisa akses semuanya (bypass total/scope modul), jadi gak ada kebutuhan
 * duplikasi menu di 2 modul. UPDATE baris existing (bukan insert baru),
 * supaya grant `level_menu` yg sudah ada TETAP NYAMBUNG (menu_id gak
 * berubah, cuma modul_id/nama_rute/induk_id-nya).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->where('kode', 'adm.master.kode_anggaran')->update([
            'modul_id' => 2, 'induk_id' => null, 'kode' => 'psd.kode_anggaran',
            'nama_rute' => 'persediaan.kode-anggaran.index', 'no_urut' => 4, 'updated_at' => now(),
        ]);

        DB::table('menu')->where('kode', 'adm.master.struktur_anggaran')->update([
            'modul_id' => 2, 'induk_id' => null, 'kode' => 'psd.struktur_anggaran',
            'nama_rute' => 'persediaan.struktur-anggaran.index', 'no_urut' => 5, 'updated_at' => now(),
        ]);

        DB::table('menu')->where('kode', 'adm.master.sumber_dana')->update([
            'modul_id' => 2, 'induk_id' => null, 'kode' => 'psd.sumber_dana',
            'nama_rute' => 'persediaan.sumber-dana.index', 'no_urut' => 6, 'updated_at' => now(),
        ]);

        // Grup "Master Barang" (id 24) + 2 anak (25 Jenis Barang, 26 Barang)
        DB::table('menu')->where('kode', 'adm.rekening_barang')->update([
            'modul_id' => 2, 'no_urut' => 7, 'updated_at' => now(),
        ]);
        DB::table('menu')->where('kode', 'adm.rekening_barang.jenis')->update([
            'modul_id' => 2, 'kode' => 'psd.rekening_barang.jenis',
            'nama_rute' => 'persediaan.jenis-barang.index', 'updated_at' => now(),
        ]);
        DB::table('menu')->where('kode', 'adm.rekening_barang.barang')->update([
            'modul_id' => 2, 'kode' => 'psd.rekening_barang.barang',
            'nama_rute' => 'persediaan.barang.index', 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menu')->where('id', 20)->update([
            'modul_id' => 1, 'induk_id' => 16, 'kode' => 'adm.master.kode_anggaran',
            'nama_rute' => 'admin.kode-anggaran.index', 'no_urut' => 5, 'updated_at' => now(),
        ]);
        DB::table('menu')->where('id', 21)->update([
            'modul_id' => 1, 'induk_id' => 16, 'kode' => 'adm.master.struktur_anggaran',
            'nama_rute' => 'admin.struktur-anggaran.index', 'no_urut' => 6, 'updated_at' => now(),
        ]);
        DB::table('menu')->where('id', 32)->update([
            'modul_id' => 1, 'induk_id' => 16, 'kode' => 'adm.master.sumber_dana',
            'nama_rute' => 'admin.sumber-dana.index', 'no_urut' => 7, 'updated_at' => now(),
        ]);
        DB::table('menu')->where('id', 24)->update([
            'modul_id' => 1, 'no_urut' => 4, 'updated_at' => now(),
        ]);
        DB::table('menu')->where('id', 25)->update([
            'modul_id' => 1, 'kode' => 'adm.rekening_barang.jenis',
            'nama_rute' => 'admin.jenis-barang.index', 'updated_at' => now(),
        ]);
        DB::table('menu')->where('id', 26)->update([
            'modul_id' => 1, 'kode' => 'adm.rekening_barang.barang',
            'nama_rute' => 'admin.barang.index', 'updated_at' => now(),
        ]);
    }
};
