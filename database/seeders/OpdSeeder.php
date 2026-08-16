<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OpdSeeder extends Seeder
{
    public function run(): void
    {
        $opdId = DB::table('opd')->insertGetId([
            'kode'         => 'PPKAD',
            'nama'         => 'Badan Pengelolaan Keuangan dan Aset Daerah',
            'alamat'       => 'Jl. Contoh No. 1, Kota Contoh',
            'telepon'      => '(0451) 123456',
            'status_aktif' => true,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        DB::table('unit_kerja')->insertOrIgnore([
            [
                'opd_id'       => $opdId,
                'kode'         => 'PPKAD-01',
                'nama'         => 'Sekretariat',
                'status_aktif' => true,
                'created_at'   => now(),
                'updated_at'   => now(),
            ],
            [
                'opd_id'       => $opdId,
                'kode'         => 'PPKAD-02',
                'nama'         => 'Bidang Anggaran',
                'status_aktif' => true,
                'created_at'   => now(),
                'updated_at'   => now(),
            ],
            [
                'opd_id'       => $opdId,
                'kode'         => 'PPKAD-03',
                'nama'         => 'Bidang Perbendaharaan',
                'status_aktif' => true,
                'created_at'   => now(),
                'updated_at'   => now(),
            ],
            [
                'opd_id'       => $opdId,
                'kode'         => 'PPKAD-04',
                'nama'         => 'Bidang Aset',
                'status_aktif' => true,
                'created_at'   => now(),
                'updated_at'   => now(),
            ],
        ]);
    }
}
