<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Format nomor dokumen Pengadaan per OPD/UPT. Tanpa baris = format bawaan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('format_nomor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opd_id')->constrained('opd')->cascadeOnDelete();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja')->cascadeOnDelete();
            $table->json('format');
            // Nomor urut berikutnya (lanjutan agenda lama), hanya berlaku di tahun tsb.
            $table->unsignedInteger('urut_pesanan')->nullable();
            $table->unsignedInteger('urut_tugas')->nullable();
            $table->unsignedSmallInteger('tahun_urut')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('format_nomor');
    }
};
