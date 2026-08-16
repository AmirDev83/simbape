<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kode rekening barang persediaan (hierarki 8 level)
        Schema::create('kode_rekening', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50);
            $table->string('nama', 255);
            $table->tinyInteger('level');          // 1-8 sesuai hierarki rekening
            $table->foreignId('induk_id')->nullable()->constrained('kode_rekening')->onDelete('cascade');
            $table->string('satuan', 50)->nullable(); // satuan barang: unit, set, rim, lembar, dll
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();

            $table->index('level');
            $table->index('induk_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kode_rekening');
    }
};
