<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Nama jabatan yang tercetak di surat, bisa diubah user (mis. "Plt. Kepala Badan ..."). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_pengurus_pekerjaan', function (Blueprint $table) {
            $table->string('nama_jabatan', 200)->nullable()->after('pegawai_id');
        });
    }

    public function down(): void
    {
        Schema::table('data_pengurus_pekerjaan', function (Blueprint $table) {
            $table->dropColumn('nama_jabatan');
        });
    }
};
