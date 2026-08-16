<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * ⚠️ Diperbaiki 2026-08-08 -- sebelumnya masih pakai kolom `peran`/
 * `is_super_admin` (dihapus dari `pengguna`) dan menulis ke
 * `akses_modul_pengguna`/`akses_menu_pengguna` (sudah tidak dibaca kode
 * manapun lagi). Sekarang pakai `level_id` ke tabel `level` -- lihat
 * `App\Models\Level` & migrasi `2026_08_08_190001_create_level_tables`.
 *
 * ⚠️ Catatan urutan seeding utk INSTALL FRESH (`migrate:fresh --seed`):
 * migrasi `2026_08_08_190001` MENCOBA seed grant default level "Operator"
 * dgn query ke tabel `menu` -- tapi `menu` baru terisi datanya lewat
 * `MenuSeeder` yg jalan BELAKANGAN (seeder jalan setelah SEMUA migrasi,
 * bukan di antaranya). Artinya di install fresh, grant default Operator
 * dari migrasi itu KEMUNGKINAN BESAR KOSONG (tabel menu masih kosong pas
 * migrasi jalan). Belum diperbaiki (di luar cakupan sesi ini) -- kalau
 * install fresh & Operator ternyata gak py akses apa pun, ini
 * penyebabnya. Perbaikan yg benar: pindahkan seeding grant default
 * Operator dari migrasi ke seeder ini (jalan SETELAH MenuSeeder), bukan
 * di migrasi.
 */
class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        $opdId = DB::table('opd')->where('kode', 'PPKAD')->value('id');
        $superAdminLevelId = DB::table('level')->where('nama', 'Super Admin')->value('id');

        // ── Super Admin (Programmer) ─────────────────────────────────────
        $superAdminId = DB::table('pengguna')->insertGetId([
            'username'       => 'programmer',
            'email'          => 'superadmin@simbape.local',
            'password'       => Hash::make('pwd123456789'),
            'level_id'       => $superAdminLevelId,
            'status_aktif'   => true,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        // Buatkan juga data pegawai dummy untuk pengguna ini
        $pegawaiId = DB::table('pegawai')->insertGetId([
            'opd_id'       => $opdId,
            'nip'          => 'programmer',
            'nama'         => 'Super Administrator',
            'jabatan'      => 'Programmer / Admin Sistem',
            'status_aktif' => true,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        // Hubungkan pengguna dengan pegawai
        DB::table('pengguna')->where('id', $superAdminId)->update([
            'pegawai_id' => $pegawaiId
        ]);

        // Super Admin bypass total (tipe_scope=bypass_total) -- TIDAK
        // perlu baris level_modul/level_menu sama sekali, lihat
        // Pengguna::isSuperAdmin()/getIzinMenu()/punyaAksesMod().
    }
}
