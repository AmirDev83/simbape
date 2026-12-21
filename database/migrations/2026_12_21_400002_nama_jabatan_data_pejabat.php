<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Nama jabatan Pimpinan & Bendahara yang tercetak di surat, bisa diubah user. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_pejabat', function (Blueprint $table) {
            $table->string('pimpinan_jabatan', 200)->nullable()->after('pimpinan_pegawai_id');
            $table->string('bendahara_jabatan', 200)->nullable()->after('bendahara_pegawai_id');
        });
    }

    public function down(): void
    {
        Schema::table('data_pejabat', function (Blueprint $table) {
            $table->dropColumn(['pimpinan_jabatan', 'bendahara_jabatan']);
        });
    }
};
