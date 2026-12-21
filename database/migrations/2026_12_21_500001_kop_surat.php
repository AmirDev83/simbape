<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kop surat (file Word) per OPD/UPT, dipakai di cetakan Pengadaan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kop_surat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opd_id')->constrained('opd')->cascadeOnDelete();
            // NULL = kop milik OPD; terisi = kop milik UPT itu.
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja')->cascadeOnDelete();
            $table->string('nama_file', 200);
            $table->string('path_word');
            $table->string('path_gambar');
            $table->decimal('lebar_mm', 6, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kop_surat');
    }
};
