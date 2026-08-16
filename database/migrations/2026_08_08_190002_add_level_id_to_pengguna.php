<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `pengguna.level_id` gantikan `peran` (string) + `is_super_admin`
 * (boolean terpisah) -- SATU FK ke tabel `level` (migrasi
 * 2026_08_08_190001) jadi sumber kebenaran tunggal utk scope DAN menu
 * pengguna itu. Backfill: baris `is_super_admin=true` -> level "Super
 * Admin"; sisanya (semua `peran='operator'` saat ini) -> level
 * "Operator". Kolom `peran`/`is_super_admin` DIHAPUS sesudahnya --
 * `Pengguna::isSuperAdmin()`/`isAdmin()` sekarang baca `level.tipe_scope`
 * lewat relasi, bukan kolom fisik lagi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->foreignId('level_id')->nullable()->after('pegawai_id')->constrained('level')->onDelete('restrict');
        });

        $superAdminLevelId = DB::table('level')->where('nama', 'Super Admin')->value('id');
        $operatorLevelId = DB::table('level')->where('nama', 'Operator')->value('id');

        DB::table('pengguna')->where('is_super_admin', true)->update(['level_id' => $superAdminLevelId]);
        DB::table('pengguna')->where('is_super_admin', false)->update(['level_id' => $operatorLevelId]);

        Schema::table('pengguna', function (Blueprint $table) {
            $table->foreignId('level_id')->nullable(false)->change();
            $table->dropColumn(['peran', 'is_super_admin']);
        });
    }

    public function down(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->string('peran', 50)->default('operator')->after('level_id');
            $table->boolean('is_super_admin')->default(false)->after('peran');
        });

        DB::table('pengguna')->update([
            'peran' => DB::raw("(SELECT CASE WHEN level.tipe_scope = 'bypass_total' THEN 'super_admin' WHEN level.tipe_scope = 'bypass_scope' THEN 'admin' ELSE 'operator' END FROM " . (Schema::getConnection()->getTablePrefix()) . "level AS level WHERE level.id = " . (Schema::getConnection()->getTablePrefix()) . "pengguna.level_id)"),
        ]);
        DB::table('pengguna')->update([
            'is_super_admin' => DB::raw("(SELECT level.tipe_scope = 'bypass_total' FROM " . (Schema::getConnection()->getTablePrefix()) . "level AS level WHERE level.id = " . (Schema::getConnection()->getTablePrefix()) . "pengguna.level_id)"),
        ]);

        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropConstrainedForeignId('level_id');
        });
    }
};
