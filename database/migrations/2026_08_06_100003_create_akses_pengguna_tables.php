<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Akses modul per pengguna
        Schema::create('akses_modul_pengguna', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('pengguna')->onDelete('cascade');
            $table->foreignId('modul_id')->constrained('modul')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['pengguna_id', 'modul_id']);
        });

        // Akses menu per pengguna beserta hak aksinya
        Schema::create('akses_menu_pengguna', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('pengguna')->onDelete('cascade');
            $table->foreignId('menu_id')->constrained('menu')->onDelete('cascade');
            $table->boolean('boleh_lihat')->default(false);
            $table->boolean('boleh_tambah')->default(false);
            $table->boolean('boleh_ubah')->default(false);
            $table->boolean('boleh_hapus')->default(false);
            $table->boolean('boleh_ekspor')->default(false);
            $table->boolean('boleh_verifikasi')->default(false);
            $table->timestamps();

            $table->unique(['pengguna_id', 'menu_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akses_menu_pengguna');
        Schema::dropIfExists('akses_modul_pengguna');
    }
};
