<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modul_id')->constrained('modul')->onDelete('cascade');
            $table->foreignId('induk_id')->nullable()->constrained('menu')->onDelete('cascade');
            $table->string('kode', 50)->unique();
            $table->string('nama', 100);
            $table->string('nama_rute', 150)->nullable();
            $table->string('ikon', 100)->nullable();
            $table->integer('no_urut')->default(0);
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu');
    }
};
