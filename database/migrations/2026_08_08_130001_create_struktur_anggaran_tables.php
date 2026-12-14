<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Struktur Anggaran (FSD §6, §8 backlog) — Fungsi → Urusan → Program →
 * Kegiatan → Sub Kegiatan, rantai FK berjenjang (BUKAN 1 tabel
 * self-referencing spt Kode Rekening/Anggaran, krn tiap level punya
 * makna & kolom yg beda-beda secara semantik di Permendagri). Struktur
 * ini PERSISTEN lintas tahun anggaran (beda dari RKA upload Excel tiap
 * tahun di sistem lama) — dipilih dari sini saat input RKA (Fase 2),
 * bukan diketik ulang. `sub_kegiatan_anggaran` SENGAJA terikat `opd_id`
 * (bukan `unit_kerja_id` juga) — level ini representasi "kegiatan milik
 * 1 OPD", bukan dipecah lagi per-UPT; keputusan desain sesuai FSD, kalau
 * ternyata perlu granularitas UPT nanti di Fase 2 baru ditambah.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Fresh install: 2026_08_06_100006 sudah bikin versi lama 5 tabel ini (kosong) -- ganti dgn skema baru
        Schema::disableForeignKeyConstraints();
        foreach (['sub_kegiatan_anggaran', 'kegiatan_anggaran', 'program_anggaran', 'urusan_anggaran', 'fungsi_anggaran'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
        Schema::enableForeignKeyConstraints();

        Schema::create('fungsi_anggaran', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 255);
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('urusan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fungsi_id')->constrained('fungsi_anggaran')->onDelete('cascade');
            $table->string('kode', 10);
            $table->string('nama', 255);
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();

            $table->unique(['fungsi_id', 'kode']);
        });

        Schema::create('program_anggaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('urusan_id')->constrained('urusan_anggaran')->onDelete('cascade');
            $table->string('kode', 20);
            $table->string('nama', 255);
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();

            $table->unique(['urusan_id', 'kode']);
        });

        Schema::create('kegiatan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('program_anggaran')->onDelete('cascade');
            $table->string('kode', 20);
            $table->string('nama', 255);
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();

            $table->unique(['program_id', 'kode']);
        });

        Schema::create('sub_kegiatan_anggaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')->constrained('kegiatan_anggaran')->onDelete('cascade');
            $table->foreignId('opd_id')->constrained('opd')->onDelete('cascade');
            $table->string('kode', 30);
            $table->string('nama', 255);
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();

            $table->unique(['kegiatan_id', 'opd_id', 'kode']);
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
