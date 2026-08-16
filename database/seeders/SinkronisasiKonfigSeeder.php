<?php

namespace Database\Seeders;

use App\Models\SinkronisasiKonfig;
use Illuminate\Database\Seeder;

/**
 * Seed 2 baris tetap tbl_sinkronisasi_konfig (entitas unik: opd_upt,
 * pegawai) supaya halaman "Integrasi apisimak" selalu punya sesuatu untuk
 * diedit -- endpoint_url/kredensial dikosongkan dulu (is_active=false)
 * sampai admin isi base_url + token asli dari pemilik apisimak.
 * Kontrak endpoint & auth: FSD_SIMBAPE.md §6.1a/§6.1b.
 */
class SinkronisasiKonfigSeeder extends Seeder
{
    public function run(): void
    {
        SinkronisasiKonfig::firstOrCreate(
            ['entitas' => 'opd_upt'],
            [
                'nama' => 'Sinkronisasi OPD & UPT',
                'endpoint_url' => null,
                'metode_autentikasi' => 'bearer_token',
                'interval_sinkron' => 'manual',
                'is_active' => false,
            ]
        );

        SinkronisasiKonfig::firstOrCreate(
            ['entitas' => 'pegawai'],
            [
                'nama' => 'Pencarian Pegawai (per NIP)',
                'endpoint_url' => null,
                'metode_autentikasi' => 'bearer_token',
                'interval_sinkron' => 'manual',
                'is_active' => false,
            ]
        );

        $this->command?->info('Konfigurasi sinkronisasi apisimak (opd_upt & pegawai) berhasil di-seed.');
    }
}
