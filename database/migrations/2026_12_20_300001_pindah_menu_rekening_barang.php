<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** "Master Rekening Barang" -> "Rekening Barang", dipindah tepat di atas menu Import RKA. */
return new class extends Migration
{
    public function up(): void
    {
        $grup = DB::table('menu')->where('kode', 'adm.rekening_barang')->first();
        $import = DB::table('menu')->where('kode', 'psd.rka_import')->first();
        if (! $grup || ! $import) {
            return;
        }

        DB::table('menu')->where('modul_id', $grup->modul_id)->whereNull('induk_id')
            ->where('id', '!=', $grup->id)->where('no_urut', '>=', $import->no_urut)
            ->increment('no_urut');

        DB::table('menu')->where('id', $grup->id)->update(['nama' => 'Rekening Barang', 'no_urut' => $import->no_urut]);
    }

    public function down(): void
    {
        $grup = DB::table('menu')->where('kode', 'adm.rekening_barang')->first();
        if (! $grup) {
            return;
        }

        DB::table('menu')->where('modul_id', $grup->modul_id)->whereNull('induk_id')
            ->where('no_urut', '>', $grup->no_urut)
            ->decrement('no_urut');

        DB::table('menu')->where('id', $grup->id)->update(['nama' => 'Master Rekening Barang', 'no_urut' => 8]);
    }
};
