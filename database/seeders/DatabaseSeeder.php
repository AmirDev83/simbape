<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            OpdSeeder::class,                 // 1. OPD & Unit Kerja
            ModulSeeder::class,                // 2. Modul
            MenuSeeder::class,                 // 3. Menu (butuh modul)
            PenggunaSeeder::class,              // 4. Super Admin (butuh pegawai, modul, menu)
            SinkronisasiKonfigSeeder::class,     // 5. Konfigurasi apisimak (kosong, diisi admin nanti)
        ]);
    }
}
