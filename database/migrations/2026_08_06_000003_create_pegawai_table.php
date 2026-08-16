<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opd_id')->constrained('opd')->onDelete('cascade');
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja')->onDelete('cascade');
            $table->string('nip', 30)->unique();
            $table->string('nama', 255);
            $table->string('jabatan', 255)->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawai');
    }
};
