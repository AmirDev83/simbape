<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Grant menu "Pengaturan Aplikasi" (Persediaan > Konfigurasi, route
 * `persediaan.pengaturan.index`) ke level Admin & Operator -- satu-satunya
 * menu Persediaan yg sempat 0 grant (dicek 2026-08-16, semua menu lain
 * sudah di-grant user manual). Halaman ini murni Lihat+Ubah (kontak OPD),
 * gak ada Tambah/Hapus/Ekspor/Verifikasi -- grant cuma 2 kolom itu, pola
 * beda dari `psd.konfigurasi.ruangan` (CRUD penuh) krn sifat halamannya
 * emang beda. Super Admin bypass otomatis, gak perlu baris.
 */
return new class extends Migration
{
    public function up(): void
    {
        $menuId = DB::table('menu')->where('nama_rute', 'persediaan.pengaturan.index')->value('id');
        if (! $menuId) {
            return;
        }

        foreach (['Admin', 'Operator'] as $namaLevel) {
            $levelId = DB::table('level')->where('nama', $namaLevel)->value('id');
            if (! $levelId) {
                continue;
            }

            DB::table('level_menu')->updateOrInsert(
                ['level_id' => $levelId, 'menu_id' => $menuId],
                [
                    'boleh_lihat' => true,
                    'boleh_tambah' => false,
                    'boleh_ubah' => true,
                    'boleh_hapus' => false,
                    'boleh_ekspor' => false,
                    'boleh_verifikasi' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        $menuId = DB::table('menu')->where('nama_rute', 'persediaan.pengaturan.index')->value('id');
        if ($menuId) {
            DB::table('level_menu')->where('menu_id', $menuId)->delete();
        }
    }
};
