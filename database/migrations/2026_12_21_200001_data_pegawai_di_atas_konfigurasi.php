<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Menu Persediaan: Data Pegawai dipindah ke atas grup Konfigurasi (pegawai diisi lebih dulu). */
return new class extends Migration
{
    public function up(): void
    {
        $this->urutkan(['psd.data_pegawai' => 1, 'psd.konfigurasi' => 2, 'psd.rekanan' => 3]);
    }

    public function down(): void
    {
        $this->urutkan(['psd.konfigurasi' => 1, 'psd.rekanan' => 2, 'psd.data_pegawai' => 3]);
    }

    private function urutkan(array $urutan): void
    {
        foreach ($urutan as $kode => $no) {
            DB::table('menu')->where('kode', $kode)->update(['no_urut' => $no]);
        }
    }
};
