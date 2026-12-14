<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kode Anggaran (FSD §6, gantikan `ms_rek1..6` sistem lama) -- hierarki 6
 * level self-referencing via `induk_id`, pola identik `kode_rekening`
 * (beda cuma kedalaman & tidak ada kolom `satuan`).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Fresh install: 2026_08_06_100005 sudah bikin versi lama tabel ini (kosong) -- ganti dgn skema baru
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('kode_anggaran');
        Schema::enableForeignKeyConstraints();

        Schema::create('kode_anggaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('induk_id')->nullable()->constrained('kode_anggaran')->onDelete('cascade');
            $table->unsignedTinyInteger('level'); // 1-6
            $table->string('kode', 30);
            $table->string('nama', 255);
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();

            $table->unique(['induk_id', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kode_anggaran');
    }
};
