<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Menu "Pengaturan Aplikasi" (Persediaan) menjadi "Kop Surat Instansi". Hak akses tidak berubah. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.pengaturan.index')->update(['nama' => 'Kop Surat Instansi']);
    }

    public function down(): void
    {
        DB::table('menu')->where('nama_rute', 'persediaan.pengaturan.index')->update(['nama' => 'Pengaturan Aplikasi']);
    }
};
