<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** SK pengangkatan (dikutip di Berita Acara & Surat Tugas). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('data_pengurus_pekerjaan', function (Blueprint $table) {
            $table->string('no_sk', 100)->nullable()->after('nama_jabatan');
            $table->date('tgl_sk')->nullable()->after('no_sk');
        });
    }

    public function down(): void
    {
        Schema::table('data_pengurus_pekerjaan', function (Blueprint $table) {
            $table->dropColumn(['no_sk', 'tgl_sk']);
        });
    }
};
