<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keputusan user 2026-08-07: default username & password akun baru = NIP
 * pegawai, email tidak wajib, dan akun WAJIB ganti username+password saat
 * login pertama. `email` dilonggarkan jadi nullable (unique tetap jalan --
 * MySQL izinkan banyak NULL di kolom unique). Pakai raw SQL (bukan
 * ->change()) krn doctrine/dbal belum terpasang, sama spt migrasi lain di
 * proyek ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->boolean('wajib_ganti_kredensial')->default(false)->after('status_aktif');
        });

        $prefix = Schema::getConnection()->getTablePrefix();
        DB::statement("ALTER TABLE `{$prefix}pengguna` MODIFY `email` VARCHAR(100) NULL");
    }

    public function down(): void
    {
        $prefix = Schema::getConnection()->getTablePrefix();
        DB::statement("ALTER TABLE `{$prefix}pengguna` MODIFY `email` VARCHAR(100) NOT NULL");

        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropColumn('wajib_ganti_kredensial');
        });
    }
};
