<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $modulId = DB::table('modul')->where('kode', 'administrator')->value('id');

        if (!$modulId) {
            return;
        }

        // Idempotent: sudah dijalankan oleh migrasi 2026_08_07_999999_seed_initial_modul_and_menu
        if (DB::table('menu')->exists()) {
            return;
        }

        // ─── LEVEL 1: Menu tanpa induk (parent) ──────────────────────────────────

        // Beranda selalu ada di setiap modul
        $homeId = DB::table('menu')->insertGetId([
            'modul_id'     => $modulId,
            'induk_id'     => null,
            'kode'         => 'adm.home',
            'nama'         => 'Beranda',
            'nama_rute'    => 'admin.home',
            'ikon'         => 'home',
            'no_urut'      => 1,
            'status_aktif' => true,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        // Group: Sistem (Modul, Menu, Hak Akses)
        $sistemId = DB::table('menu')->insertGetId([
            'modul_id'     => $modulId,
            'induk_id'     => null,
            'kode'         => 'adm.sistem',
            'nama'         => 'Sistem',
            'nama_rute'    => null, // Grup, tidak punya rute sendiri
            'ikon'         => 'cog-6-tooth',
            'no_urut'      => 2,
            'status_aktif' => true,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        // Group: Master Data (data referensi -- OPD, Unit Kerja, dst -- sengaja tetap
        // di bawah Administrator, bukan modul terpisah; keputusan user 2026-08-07)
        $masterDataId = DB::table('menu')->insertGetId([
            'modul_id'     => $modulId,
            'induk_id'     => null,
            'kode'         => 'adm.master',
            'nama'         => 'Master Data',
            'nama_rute'    => null,
            'ikon'         => 'building-office-2',
            'no_urut'      => 3,
            'status_aktif' => true,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        // Group: Manajemen User
        $userMgmtId = DB::table('menu')->insertGetId([
            'modul_id'     => $modulId,
            'induk_id'     => null,
            'kode'         => 'adm.users',
            'nama'         => 'Manajemen User',
            'nama_rute'    => null,
            'ikon'         => 'users',
            'no_urut'      => 4,
            'status_aktif' => true,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        // Pengumuman (standalone) -- gabung Regulasi 2026-08-08 (kolom `kategori`), 1 menu bukan 2 lagi
        DB::table('menu')->insert([
            'modul_id'     => $modulId,
            'induk_id'     => null,
            'kode'         => 'adm.pengumuman',
            'nama'         => 'Pengumuman',
            'nama_rute'    => 'admin.pengumuman.index',
            'ikon'         => 'megaphone',
            'no_urut'      => 5,
            'status_aktif' => true,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        // Log Aktivitas (standalone)
        DB::table('menu')->insert([
            'modul_id'     => $modulId,
            'induk_id'     => null,
            'kode'         => 'adm.log',
            'nama'         => 'Log Aktivitas',
            'nama_rute'    => 'admin.log-aktivitas.index',
            'ikon'         => 'clipboard-document-list',
            'no_urut'      => 7,
            'status_aktif' => true,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        // Pengaturan (standalone)
        DB::table('menu')->insert([
            'modul_id'     => $modulId,
            'induk_id'     => null,
            'kode'         => 'adm.pengaturan',
            'nama'         => 'Pengaturan Aplikasi',
            'nama_rute'    => 'admin.pengaturan.index',
            'ikon'         => 'adjustments-horizontal',
            'no_urut'      => 8,
            'status_aktif' => true,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        // ─── LEVEL 2: Sub-menu (anak dari grup) ──────────────────────────────────

        // Sub-menu Sistem
        $subSistem = [
            [
                'kode'      => 'adm.sistem.modul',
                'nama'      => 'Modul Sistem',
                'nama_rute' => 'admin.modul.index',
                'ikon'      => 'squares-2x2',
                'no_urut'   => 1,
            ],
            [
                'kode'      => 'adm.sistem.menu',
                'nama'      => 'Menu Sistem',
                'nama_rute' => 'admin.menu.index',
                'ikon'      => 'bars-3',
                'no_urut'   => 2,
            ],
            [
                // Diganti dari "Hak Akses" (dihapus 2026-08-08, digantikan
                // sistem Level -- lihat App\Models\Level) ke "Kelola Level"
                'kode'      => 'adm.sistem.level',
                'nama'      => 'Kelola Level',
                'nama_rute' => 'admin.level.index',
                'ikon'      => 'shield-check',
                'no_urut'   => 3,
            ],
            [
                'kode'      => 'adm.sistem.integrasi_apisimak',
                'nama'      => 'Integrasi apisimak',
                'nama_rute' => 'admin.integrasi-apisimak.index',
                'ikon'      => 'archive-box',
                'no_urut'   => 4,
            ],
        ];

        foreach ($subSistem as $sub) {
            DB::table('menu')->insert(array_merge($sub, [
                'modul_id'     => $modulId,
                'induk_id'     => $sistemId,
                'status_aktif' => true,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]));
        }

        // Sub-menu Manajemen User
        $subUsers = [
            [
                'kode'      => 'adm.users.daftar',
                'nama'      => 'Daftar Pengguna',
                'nama_rute' => 'admin.pengguna.index',
                'ikon'      => 'users',
                'no_urut'   => 1,
            ],
        ];

        foreach ($subUsers as $sub) {
            DB::table('menu')->insert(array_merge($sub, [
                'modul_id'     => $modulId,
                'induk_id'     => $userMgmtId,
                'status_aktif' => true,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]));
        }

        // Sub-menu Master Data
        $subMaster = [
            [
                'kode'      => 'adm.master.opd',
                'nama'      => 'OPD / Organisasi',
                'nama_rute' => 'admin.opd.index',
                'ikon'      => 'building-office-2',
                'no_urut'   => 1,
            ],
            [
                'kode'      => 'adm.master.unit_kerja',
                'nama'      => 'Unit Kerja',
                'nama_rute' => 'admin.unit-kerja.index',
                'ikon'      => 'building-office',
                'no_urut'   => 2,
            ],
        ];

        foreach ($subMaster as $sub) {
            DB::table('menu')->insert(array_merge($sub, [
                'modul_id'     => $modulId,
                'induk_id'     => $masterDataId,
                'status_aktif' => true,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]));
        }
    }
}
