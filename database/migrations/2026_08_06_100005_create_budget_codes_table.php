<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kode anggaran (hierarki 6 level: Program, Kegiatan, Sub Kegiatan, dll)
        Schema::create('kode_anggaran', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50);
            $table->string('nama', 255);
            $table->tinyInteger('level');          // 1-6 sesuai hierarki anggaran
            $table->foreignId('induk_id')->nullable()->constrained('kode_anggaran')->onDelete('cascade');
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();

            $table->index('level');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kode_anggaran');
    }
};
