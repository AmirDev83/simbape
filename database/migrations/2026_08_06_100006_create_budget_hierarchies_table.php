<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Level 1: Fungsi (Urusan Pemerintahan)
        Schema::create('fungsi_anggaran', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 200);
        });

        // Level 2: Urusan
        Schema::create('urusan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fungsi_id')->constrained('fungsi_anggaran')->onDelete('cascade');
            $table->string('kode', 10)->unique();
            $table->string('nama', 200);
        });

        // Level 3: Program
        Schema::create('program_anggaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('urusan_id')->constrained('urusan_anggaran')->onDelete('cascade');
            $table->string('kode', 20)->unique();
            $table->string('nama', 500);
        });

        // Level 4: Kegiatan
        Schema::create('kegiatan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('program_anggaran')->onDelete('cascade');
            $table->string('kode', 30)->unique();
            $table->string('nama', 500);
        });

        // Level 5: Sub Kegiatan (terikat ke OPD)
        Schema::create('sub_kegiatan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')->constrained('kegiatan_anggaran')->onDelete('cascade');
            $table->foreignId('opd_id')->constrained('opd')->onDelete('cascade');
            $table->string('kode', 50)->unique();
            $table->string('nama', 500);
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_kegiatan_anggaran');
        Schema::dropIfExists('kegiatan_anggaran');
        Schema::dropIfExists('program_anggaran');
        Schema::dropIfExists('urusan_anggaran');
        Schema::dropIfExists('fungsi_anggaran');
    }
};
